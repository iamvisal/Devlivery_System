<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\CustomerForm;
use common\exceptions\ValidationException;
use common\models\Customer;
use common\services\CustomerService;
use Yii;
use yii\web\Response;

class CustomerController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['actions' => ['index', 'view'], 'allow' => true, 'roles' => ['customers.view']],
            ['actions' => ['create', 'update'], 'allow' => true, 'roles' => ['customers.manage']],
            ['actions' => ['delete'], 'verbs' => ['POST'], 'allow' => true, 'roles' => ['customers.manage']],
        ];
    }

    public function actionIndex(): string
    {
        $this->title = 'Customers';
        $this->params['breadcrumbs'][] = 'Customers';

        $search = new Customer();
        $dataProvider = $search->search(Yii::$app->request->get());

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'search' => Yii::$app->request->get(),
        ]);
    }

    public function actionView(int $id): string
    {
        $customer = $this->findModel(Customer::class, $id);
        $this->title = 'Customer: ' . $customer->customer_name;
        $this->params['breadcrumbs'][] = ['label' => 'Customers', 'url' => ['index']];
        $this->params['breadcrumbs'][] = $customer->customer_name;

        $orders = $customer->getOrders()->orderBy(['id' => SORT_DESC])->limit(25)->all();

        return $this->render('view', [
            'model' => $customer,
            'orders' => $orders,
        ]);
    }

    public function actionCreate(): Response|string
    {
        $this->title = 'Create customer';
        $this->params['breadcrumbs'][] = ['label' => 'Customers', 'url' => ['index']];
        $this->params['breadcrumbs'][] = 'Create';

        $form = new CustomerForm();
        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            try {
                $customer = $form->save();
                Yii::$app->session->setFlash('success', 'Customer "' . $customer->customer_name . '" created.');
                return $this->redirect(['view', 'id' => $customer->id]);
            } catch (ValidationException $e) {
                $form->addErrors($e->errors);
            } catch (\Throwable $e) {
                $this->flashError($e);
            }
        }

        return $this->render('create', ['model' => $form]);
    }

    public function actionUpdate(int $id): Response|string
    {
        $customer = $this->findModel(Customer::class, $id);
        $this->title = 'Edit customer: ' . $customer->customer_name;
        $this->params['breadcrumbs'][] = ['label' => 'Customers', 'url' => ['index']];
        $this->params['breadcrumbs'][] = ['label' => $customer->customer_name, 'url' => ['view', 'id' => $customer->id]];
        $this->params['breadcrumbs'][] = 'Edit';

        $form = new CustomerForm();
        $form->initFromCustomer($customer);

        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            try {
                $form->save();
                Yii::$app->session->setFlash('success', 'Customer updated.');
                return $this->redirect(['view', 'id' => $customer->id]);
            } catch (ValidationException $e) {
                $form->addErrors($e->errors);
            } catch (\Throwable $e) {
                $this->flashError($e);
            }
        }

        return $this->render('update', ['model' => $form, 'customer' => $customer]);
    }

    public function actionDelete(int $id): Response
    {
        $customer = $this->findModel(Customer::class, $id);
        try {
            (new CustomerService())->softDelete($customer);
            Yii::$app->session->setFlash('success', 'Customer deleted.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }
        return $this->redirect(['index']);
    }
}
