<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\OrderForm;
use common\enums\OrderStatus;
use common\exceptions\ServiceException;
use common\exceptions\ValidationException;
use common\models\Customer;
use common\models\Order;
use common\services\OrderService;
use Yii;
use yii\helpers\ArrayHelper;
use yii\web\Response;

class OrderController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['actions' => ['index', 'view'], 'allow' => true, 'roles' => ['orders.view']],
            ['actions' => ['create', 'update'], 'allow' => true, 'roles' => ['orders.manage']],
            ['actions' => ['status'], 'verbs' => ['POST'], 'allow' => true, 'roles' => ['orders.status']],
        ];
    }

    public function actionIndex(): string
    {
        $this->title = 'Orders';
        $this->params['breadcrumbs'][] = 'Orders';

        $search = new Order();
        $dataProvider = $search->search(Yii::$app->request->get());

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'search' => Yii::$app->request->get(),
            'customers' => $this->customerOptions(),
        ]);
    }

    public function actionView(int $id): string
    {
        $order = $this->findModel(Order::class, $id);
        $this->title = 'Order: ' . $order->order_number;
        $this->params['breadcrumbs'][] = ['label' => 'Orders', 'url' => ['index']];
        $this->params['breadcrumbs'][] = $order->order_number;

        $allowedStatuses = [];
        foreach (OrderStatus::transitions()[$order->status] ?? [] as $status) {
            $allowedStatuses[$status] = OrderStatus::labels()[$status];
        }
        if ($order->getDelivery()->exists()) {
            unset($allowedStatuses[OrderStatus::CANCELLED]);
        }

        return $this->render('view', [
            'model' => $order,
            'allowedStatuses' => $allowedStatuses,
        ]);
    }

    public function actionCreate(): Response|string
    {
        $this->title = 'Create order';
        $this->params['breadcrumbs'][] = ['label' => 'Orders', 'url' => ['index']];
        $this->params['breadcrumbs'][] = 'Create';

        $form = new OrderForm();
        $form->items = [['item_name' => '', 'quantity' => 1, 'unit_price' => '0.00']];
        $form->customer_id = (string) Yii::$app->request->get('customer_id', '');

        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            try {
                $order = $form->create((int) Yii::$app->user->id);
                Yii::$app->session->setFlash('success', 'Order ' . $order->order_number . ' created.');
                return $this->redirect(['view', 'id' => $order->id]);
            } catch (ValidationException $e) {
                $form->addErrors($e->errors);
            } catch (\Throwable $e) {
                $this->flashError($e);
            }
        }

        return $this->render('create', ['model' => $form, 'customers' => $this->customerOptions()]);
    }

    public function actionUpdate(int $id): Response|string
    {
        $order = $this->findModel(Order::class, $id);
        $this->title = 'Edit order: ' . $order->order_number;
        $this->params['breadcrumbs'][] = ['label' => 'Orders', 'url' => ['index']];
        $this->params['breadcrumbs'][] = ['label' => $order->order_number, 'url' => ['view', 'id' => $order->id]];
        $this->params['breadcrumbs'][] = 'Edit';

        $form = new OrderForm();
        $form->initFromOrder($order);

        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            try {
                $form->update($order);
                Yii::$app->session->setFlash('success', 'Order updated.');
                return $this->redirect(['view', 'id' => $order->id]);
            } catch (ValidationException $e) {
                $form->addErrors($e->errors);
            } catch (\Throwable $e) {
                $this->flashError($e);
            }
        }

        return $this->render('update', [
            'model' => $form,
            'order' => $order,
            'customers' => $this->customerOptions(),
        ]);
    }

    public function actionStatus(int $id): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['view', 'id' => $id]);
        }
        $order = $this->findModel(Order::class, $id);
        $newStatus = (string) Yii::$app->request->post('new_status', '');
        $remarks = trim((string) Yii::$app->request->post('remarks', ''));

        try {
            if (!array_key_exists($newStatus, OrderStatus::labels())) {
                throw new ServiceException('Invalid order status.');
            }
            (new OrderService())->transition($order, $newStatus, (int) Yii::$app->user->id, $remarks ?: null);
            Yii::$app->session->setFlash('success', 'Order status updated.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }
        return $this->redirect(['view', 'id' => $order->id]);
    }

    /**
     * @return array<int, string>
     */
    private function customerOptions(): array
    {
        $customers = Customer::findActive()->orderBy(['customer_name' => SORT_ASC])->all();
        return ArrayHelper::map($customers, 'id', static fn (Customer $c) => $c->customer_name . ' (' . $c->customer_code . ')');
    }
}
