<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\enums\DeliveryStatus;
use common\enums\ProofType;
use common\exceptions\ServiceException;
use common\models\Delivery;
use common\models\DeliveryProof;
use common\services\AuditLogService;
use common\services\DeliveryService;
use common\services\FileStorageService;
use Yii;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

class DeliveryController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['allow' => true, 'roles' => ['driver.access']],
        ];
    }

    public function actionIndex(): string
    {
        $this->title = 'My deliveries';
        $driver = $this->currentDriver();

        $active = Delivery::find()
            ->alias('d')
            ->innerJoin(['a' => '{{%delivery_assignments}}'], 'a.delivery_id = d.id')
            ->andWhere(['a.driver_id' => (int) $driver->id, 'a.unassigned_at' => null])
            ->andWhere(['d.status' => [DeliveryStatus::ASSIGNED, DeliveryStatus::PICKED_UP, DeliveryStatus::IN_TRANSIT]])
            ->with(['order.customer'])
            ->orderBy(['d.id' => SORT_DESC])
            ->all();

        $history = Delivery::find()
            ->alias('d')
            ->innerJoin(['a' => '{{%delivery_assignments}}'], 'a.delivery_id = d.id')
            ->andWhere(['a.driver_id' => (int) $driver->id])
            ->andWhere(['d.status' => [DeliveryStatus::DELIVERED, DeliveryStatus::FAILED, DeliveryStatus::RETURNED]])
            ->with(['order.customer'])
            ->groupBy(['d.id'])
            ->orderBy(['d.id' => SORT_DESC])
            ->limit(50)
            ->all();

        return $this->render('index', [
            'active' => $active,
            'history' => $history,
        ]);
    }

    public function actionView(int $id): string
    {
        $delivery = $this->findOwnDelivery($id);
        $driver = $this->currentDriver();
        $activeAssignment = $delivery->activeAssignment;
        if ($activeAssignment !== null && (int) $activeAssignment->driver_id !== (int) $driver->id) {
            throw new NotFoundHttpException('Delivery not found, or it is not assigned to you.');
        }
        $this->title = 'Delivery ' . $delivery->delivery_number;

        $isActive = $activeAssignment !== null;

        $allowedStatuses = [];
        if ($isActive) {
            $driverAllowed = DeliveryStatus::driverAllowed();
            foreach (DeliveryStatus::transitions()[$delivery->status] ?? [] as $status) {
                if (in_array($status, $driverAllowed, true) && $status !== DeliveryStatus::ASSIGNED) {
                    $allowedStatuses[$status] = DeliveryStatus::labels()[$status];
                }
            }
        }

        return $this->render('view', [
            'model' => $delivery,
            'allowedStatuses' => $allowedStatuses,
            'isActive' => $isActive,
        ]);
    }

    public function actionStatus(int $id): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['view', 'id' => $id]);
        }

        // Status changes require the driver's assignment to still be open.
        $delivery = $this->findOwnDelivery($id, true);

        $newStatus = (string) Yii::$app->request->post('new_status', '');
        $remarks = trim((string) Yii::$app->request->post('remarks', ''));
        $failureReason = trim((string) Yii::$app->request->post('failure_reason', ''));

        try {
            if (!in_array($newStatus, DeliveryStatus::driverAllowed(), true)) {
                throw new ServiceException('You are not allowed to set this delivery status.');
            }

            (new DeliveryService())->transition(
                $delivery,
                $newStatus,
                (int) Yii::$app->user->id,
                $remarks ?: null,
                $newStatus === DeliveryStatus::FAILED ? $failureReason : null,
            );

            Yii::$app->session->setFlash('success', 'Delivery marked as ' . (DeliveryStatus::labels()[$newStatus] ?? $newStatus) . '.');
        } catch (\Throwable $e) {
            Yii::$app->session->setFlash('error', $e->getMessage());
        }

        return $this->redirect(['view', 'id' => $delivery->id]);
    }

    public function actionProof(int $id): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['view', 'id' => $id]);
        }

        $delivery = $this->findOwnDelivery($id);
        $driver = $this->currentDriver();
        $activeAssignment = $delivery->activeAssignment;
        if ($activeAssignment !== null && (int) $activeAssignment->driver_id !== (int) $driver->id) {
            throw new NotFoundHttpException('Delivery not found, or it is not assigned to you.');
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
                'driver' => true,
            ]);

            Yii::$app->session->setFlash('success', 'Proof uploaded.');
        } catch (\Throwable $e) {
            Yii::$app->session->setFlash('error', $e->getMessage());
        }

        return $this->redirect(['view', 'id' => $delivery->id]);
    }

    public function actionDownloadProof(int $id): Response
    {
        $proof = DeliveryProof::findOne(['id' => $id]);
        if ($proof === null) {
            throw new NotFoundHttpException('Proof not found.');
        }

        // Confirm the proof's delivery belongs to this driver.
        $this->findOwnDelivery((int) $proof->delivery_id);

        $path = (new FileStorageService())->absolutePath($proof->file_path);
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $downloadName = sprintf('delivery-%d-%s.%s', $proof->delivery_id, $proof->proof_type, $extension);

        return Yii::$app->response->sendFile($path, $downloadName, ['inline' => true]);
    }
}
