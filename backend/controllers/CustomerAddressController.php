<?php

declare(strict_types=1);

namespace backend\controllers;

use common\exceptions\ValidationException;
use common\models\Customer;
use common\models\CustomerAddress;
use common\services\CustomerService;
use Yii;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class CustomerAddressController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['allow' => true, 'roles' => ['customers.manage']],
        ];
    }

    public function actionCreate(int $customer_id): Response|string
    {
        $customer = $this->findModel(Customer::class, $customer_id);
        $model = new CustomerAddress();
        $model->customer_id = (int) $customer->id;

        if ($model->load(Yii::$app->request->post())) {
            try {
                (new CustomerService())->addAddress($customer, $model->getAttributes());
                Yii::$app->session->setFlash('success', 'Address added.');
                return $this->redirect(['/customer/view', 'id' => $customer->id]);
            } catch (ValidationException $e) {
                $model->addErrors($e->errors);
            } catch (\Throwable $e) {
                $this->flashError($e);
            }
        }

        return $this->render('create', ['model' => $model, 'customer' => $customer]);
    }

    public function actionUpdate(int $id): Response|string
    {
        $model = $this->findAddress($id);
        $customer = $this->findModel(Customer::class, (int) $model->customer_id);

        if ($model->load(Yii::$app->request->post())) {
            try {
                (new CustomerService())->updateAddress($model, $model->getAttributes());
                Yii::$app->session->setFlash('success', 'Address updated.');
                return $this->redirect(['/customer/view', 'id' => $customer->id]);
            } catch (ValidationException $e) {
                $model->addErrors($e->errors);
            } catch (\Throwable $e) {
                $this->flashError($e);
            }
        }

        return $this->render('update', ['model' => $model, 'customer' => $customer]);
    }

    public function actionDelete(int $id): Response
    {
        $model = $this->findAddress($id);
        $customerId = (int) $model->customer_id;
        try {
            (new CustomerService())->deleteAddress($model);
            Yii::$app->session->setFlash('success', 'Address removed.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }
        return $this->redirect(['/customer/view', 'id' => $customerId]);
    }

    private function findAddress(int $id): CustomerAddress
    {
        $model = CustomerAddress::findOne(['id' => $id]);
        if ($model === null) {
            throw new NotFoundHttpException('Address not found.');
        }
        return $model;
    }
}
