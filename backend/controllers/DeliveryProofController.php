<?php

declare(strict_types=1);

namespace backend\controllers;

use common\enums\ProofType;
use common\exceptions\ServiceException;
use common\models\Delivery;
use common\models\DeliveryProof;
use common\services\AuditLogService;
use common\services\FileStorageService;
use Yii;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

class DeliveryProofController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['actions' => ['download'], 'allow' => true, 'roles' => ['deliveries.proof', 'deliveries.view']],
            ['actions' => ['upload', 'delete'], 'allow' => true, 'roles' => ['deliveries.proof']],
        ];
    }

    public function actionUpload(int $delivery_id): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['/delivery/view', 'id' => $delivery_id]);
        }

        $delivery = Delivery::findOne(['id' => $delivery_id]);
        if ($delivery === null) {
            throw new NotFoundHttpException('Delivery not found.');
        }

        try {
            $proofType = (string) Yii::$app->request->post('proof_type', ProofType::PHOTO);
            if (!in_array($proofType, ProofType::values(), true)) {
                throw new ServiceException('Invalid proof type.');
            }

            $file = UploadedFile::getInstanceByName('proof_file');
            if ($file === null) {
                throw new ServiceException('Choose a file to upload.');
            }

            $relativePath = (new FileStorageService())->storeProof($file, (int) $delivery->id, $proofType);

            $proof = new DeliveryProof();
            $proof->delivery_id = (int) $delivery->id;
            $proof->proof_type = $proofType;
            $proof->file_path = $relativePath;
            $proof->recipient_name = (string) Yii::$app->request->post('recipient_name', '') ?: null;
            $proof->recipient_phone = (string) Yii::$app->request->post('recipient_phone', '') ?: null;
            $proof->uploaded_by = (int) Yii::$app->user->id;

            if (!$proof->validate()) {
                (new FileStorageService())->delete($relativePath);
                throw new ServiceException((string) reset($proof->getFirstErrors()));
            }
            $proof->save(false);

            (new AuditLogService())->log('delivery.proof.upload', 'delivery_proof', (int) $proof->id, null, [
                'delivery_id' => (int) $delivery->id,
                'type' => $proofType,
            ]);

            Yii::$app->session->setFlash('success', 'Proof uploaded.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }

        return $this->redirect(['/delivery/view', 'id' => $delivery_id]);
    }

    public function actionDownload(int $id): Response
    {
        $proof = DeliveryProof::findOne(['id' => $id]);
        if ($proof === null) {
            throw new NotFoundHttpException('Proof not found.');
        }

        $path = (new FileStorageService())->absolutePath($proof->file_path);
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $downloadName = sprintf('delivery-%d-%s.%s', $proof->delivery_id, $proof->proof_type, $extension);

        (new AuditLogService())->log('delivery.proof.download', 'delivery_proof', (int) $proof->id);

        return Yii::$app->response->sendFile($path, $downloadName, ['inline' => true]);
    }

    public function actionDelete(int $id): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['/delivery/index']);
        }
        $proof = DeliveryProof::findOne(['id' => $id]);
        if ($proof === null) {
            throw new NotFoundHttpException('Proof not found.');
        }
        $deliveryId = (int) $proof->delivery_id;

        try {
            (new FileStorageService())->delete($proof->file_path);
            $proof->delete();
            (new AuditLogService())->log('delivery.proof.delete', 'delivery_proof', $id);
            Yii::$app->session->setFlash('success', 'Proof deleted.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }

        return $this->redirect(['/delivery/view', 'id' => $deliveryId]);
    }
}
