<?php

declare(strict_types=1);

namespace backend\controllers;

use common\enums\PaymentMethod;
use common\enums\PaymentStatus;
use common\exceptions\ServiceException;
use common\models\Payment;
use common\services\PaymentService;
use Yii;
use yii\web\Response;

class PaymentController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['actions' => ['index', 'view'], 'allow' => true, 'roles' => ['payments.view']],
            ['actions' => ['mark-paid', 'refund', 'method'], 'verbs' => ['POST'], 'allow' => true, 'roles' => ['payments.manage']],
        ];
    }

    public function actionIndex(): string
    {
        $this->title = 'Payments';
        $this->params['breadcrumbs'][] = 'Payments';

        $search = new Payment();
        $dataProvider = $search->search(Yii::$app->request->get());

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'search' => Yii::$app->request->get(),
        ]);
    }

    public function actionView(int $id): string
    {
        $payment = $this->findModel(Payment::class, $id);
        $this->title = 'Payment #' . $payment->id;
        $this->params['breadcrumbs'][] = ['label' => 'Payments', 'url' => ['index']];
        $this->params['breadcrumbs'][] = '#' . $payment->id;

        return $this->render('view', [
            'model' => $payment,
            'methods' => PaymentMethod::labels(),
        ]);
    }

    public function actionMarkPaid(int $id): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['view', 'id' => $id]);
        }
        $payment = $this->findModel(Payment::class, $id);
        try {
            (new PaymentService())->markPaid($payment, (int) Yii::$app->user->id, trim((string) Yii::$app->request->post('remarks', '')) ?: null);
            Yii::$app->session->setFlash('success', 'Payment marked as paid.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }
        return $this->redirect(['view', 'id' => $payment->id]);
    }

    public function actionRefund(int $id): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['view', 'id' => $id]);
        }
        $payment = $this->findModel(Payment::class, $id);
        try {
            (new PaymentService())->refund($payment, (int) Yii::$app->user->id, trim((string) Yii::$app->request->post('remarks', '')) ?: null);
            Yii::$app->session->setFlash('success', 'Payment refunded.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }
        return $this->redirect(['view', 'id' => $payment->id]);
    }

    public function actionMethod(int $id): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['view', 'id' => $id]);
        }
        $payment = $this->findModel(Payment::class, $id);
        $method = (string) Yii::$app->request->post('payment_method', '');
        try {
            (new PaymentService())->updateMethod($payment, $method);
            Yii::$app->session->setFlash('success', 'Payment method updated.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }
        return $this->redirect(['view', 'id' => $payment->id]);
    }
}
