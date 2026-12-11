<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Driver;
use common\models\DriverCashCollection;
use common\services\PaymentService;
use Yii;
use yii\bootstrap5\ActiveForm;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Driver cash collection & COD reconciliation (Step 6).
 *
 * - List collections (driver, amount, currency, receipt no, status).
 * - Record a new collection; when the driver has active COD deliveries, the
 *   pending COD payments are marked paid through [[PaymentService]].
 * - Mark a collection deposited / discrepancy.
 */
class DriverCashCollectionController extends Controller
{
    /** @var PaymentService */
    private $paymentService;

    /** @inheritdoc */
    public function init(): void
    {
        parent::init();
        $this->paymentService = Yii::createObject(PaymentService::class);
    }

    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['reconcileDriverCash'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'create' => ['post'],
                    'deposit' => ['post'],
                    'discrepancy' => ['post'],
                ],
            ],
        ];
    }

    /**
     * List collections with driver name, newest first.
     */
    public function actionIndex()
    {
        $query = DriverCashCollection::find()
            ->alias('c')
            ->joinWith('driver dr')
            ->joinWith('driver.user u')
            ->orderBy(['c.collected_at' => SORT_DESC, 'c.id' => SORT_DESC]);

        $driverId = (int) Yii::$app->request->get('driver_id', 0);
        if ($driverId > 0) {
            $query->andWhere(['c.driver_id' => $driverId]);
        }

        $provider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 25],
            'sort' => ['defaultOrder' => ['c.collected_at' => SORT_DESC]],
        ]);

        $drivers = Driver::find()
            ->alias('dr')
            ->joinWith('user u')
            ->orderBy(['u.username' => SORT_ASC])
            ->asArray()
            ->all();

        return $this->render('index', [
            'provider' => $provider,
            'drivers' => $drivers,
            'statuses' => DriverCashCollection::STATUS_MAP,
            'driverFilter' => $driverId,
        ]);
    }

    /**
     * Record a new cash collection (AJAX).
     *
     * Body (form): {driver_id, amount, currency, receipt_no, note}
     */
    public function actionCreate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $post = Yii::$app->request->post();
        $driverId = (int) ($post['driver_id'] ?? 0);
        $amount = (float) ($post['amount'] ?? 0);
        $currency = (string) ($post['currency'] ?? 'USD');
        $receiptNo = (string) ($post['receipt_no'] ?? '');
        $note = (string) ($post['note'] ?? '');

        $driver = Driver::findOne($driverId);
        if ($driver === null) {
            return ['ok' => false, 'error' => 'Driver not found.'];
        }
        if ($amount <= 0) {
            return ['ok' => false, 'error' => 'Amount must be greater than 0.'];
        }

        try {
            $result = $this->paymentService->reconcileDriverCash(
                $driver,
                $amount,
                $currency,
                (int) Yii::$app->user->id,
                $receiptNo,
                $note
            );

            return ['ok' => true, 'result' => $result];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Mark a collection deposited.
     */
    public function actionDeposit(int $id)
    {
        $collection = $this->findModel($id);
        $collection->status = DriverCashCollection::STATUS_DEPOSITED;
        $collection->updated_at = gmdate('Y-m-d H:i:s');
        $collection->save(false);
        Yii::$app->session->setFlash('success', 'Collection marked deposited.');

        return $this->redirect(['index']);
    }

    /**
     * Mark a collection as a discrepancy.
     */
    public function actionDiscrepancy(int $id)
    {
        $collection = $this->findModel($id);
        $collection->status = DriverCashCollection::STATUS_DISCREPANCY;
        $collection->updated_at = gmdate('Y-m-d H:i:s');
        $collection->save(false);
        Yii::$app->session->setFlash('warning', 'Collection marked as discrepancy.');

        return $this->redirect(['index']);
    }

    protected function findModel(int $id): DriverCashCollection
    {
        $model = DriverCashCollection::findOne($id);
        if ($model === null) {
            throw new NotFoundHttpException('Collection not found.');
        }

        return $model;
    }
}
