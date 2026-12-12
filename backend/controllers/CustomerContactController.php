<?php

declare(strict_types=1);

namespace backend\controllers;

use common\exceptions\ValidationException;
use common\models\Customer;
use common\models\CustomerContact;
use common\services\CustomerService;
use Yii;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class CustomerContactController extends BaseController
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
        $model = new CustomerContact();
        $model->customer_id = (int) $customer->id;

        if ($model->load(Yii::$app->request->post())) {
            try {
                (new CustomerService())->addContact($customer, $model->getAttributes());
                Yii::$app->session->setFlash('success', 'Contact added.');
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
        $model = $this->findContact($id);
        $customer = $this->findModel(Customer::class, (int) $model->customer_id);

        if ($model->load(Yii::$app->request->post())) {
            try {
                (new CustomerService())->updateContact($model, $model->getAttributes());
                Yii::$app->session->setFlash('success', 'Contact updated.');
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
        $model = $this->findContact($id);
        $customerId = (int) $model->customer_id;
        try {
            (new CustomerService())->deleteContact($model);
            Yii::$app->session->setFlash('success', 'Contact removed.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }
        return $this->redirect(['/customer/view', 'id' => $customerId]);
    }

    private function findContact(int $id): CustomerContact
    {
        $model = CustomerContact::findOne(['id' => $id]);
        if ($model === null) {
            throw new NotFoundHttpException('Contact not found.');
        }
        return $model;
    }
}
