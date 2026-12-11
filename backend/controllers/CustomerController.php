<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Customer;
use common\models\CustomerAddress;
use common\models\CustomerContact;
use common\models\Order;
use common\models\User;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Customer management for the admin tier.
 *
 * Manages customers plus their secondary contacts and saved pickup/delivery
 * addresses (with lat/lng).
 */
class CustomerController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['manageCustomers'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'bulk-delete' => ['post'],
                    'contact-delete' => ['post'],
                    'address-delete' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all customers.
     */
    public function actionIndex()
    {
        $query = Customer::find()->with(['user', 'contacts', 'addresses']);
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['created_at' => SORT_DESC]],
            'pagination' => ['pageSize' => 20],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single customer with its contacts and addresses.
     */
    public function actionView(int $id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new customer.
     */
    public function actionCreate()
    {
        $model = new Customer();
        $model->setScenario(Customer::SCENARIO_DEFAULT);

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $model->created_by = Yii::$app->user->id;
            if ($model->save(false)) {
                Yii::$app->session->setFlash('success', 'Customer created.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing customer.
     */
    public function actionUpdate(int $id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Customer updated.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes a customer.
     */
    public function actionDelete(int $id)
    {
        $model = $this->findModel($id);
        if (Order::find()->andWhere(['customer_id' => $id])->exists()) {
            Yii::$app->session->setFlash('error', 'Cannot delete customer with existing orders.');
        } else {
            $model->delete();
            Yii::$app->session->setFlash('success', 'Customer deleted.');
        }

        return $this->redirect(['index']);
    }

    /**
     * Adds a secondary contact to a customer.
     */
    public function actionContactCreate(int $customerId)
    {
        $customer = $this->findModel($customerId);
        $model = new CustomerContact();
        $model->customer_id = $customer->id;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Contact added.');
            return $this->redirect(['view', 'id' => $customer->id]);
        }

        return $this->render('_contact_form', [
            'model' => $model,
            'customer' => $customer,
        ]);
    }

    /**
     * Deletes a customer contact.
     */
    public function actionContactDelete(int $id)
    {
        $contact = $this->findContact($id);
        $customerId = $contact->customer_id;
        $contact->delete();
        Yii::$app->session->setFlash('success', 'Contact deleted.');

        return $this->redirect(['view', 'id' => $customerId]);
    }

    /**
     * Adds a saved pickup/delivery address to a customer.
     */
    public function actionAddressCreate(int $customerId)
    {
        $customer = $this->findModel($customerId);
        $model = new CustomerAddress();
        $model->customer_id = $customer->id;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Address saved.');
            return $this->redirect(['view', 'id' => $customer->id]);
        }

        return $this->render('_address_form', [
            'model' => $model,
            'customer' => $customer,
        ]);
    }

    /**
     * Deletes a customer address.
     */
    public function actionAddressDelete(int $id)
    {
        $address = $this->findAddress($id);
        $customerId = $address->customer_id;
        $address->delete();
        Yii::$app->session->setFlash('success', 'Address deleted.');

        return $this->redirect(['view', 'id' => $customerId]);
    }

    /**
     * Finds the customer model or throws 404.
     */
    protected function findModel(int $id): Customer
    {
        if (($model = Customer::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested customer does not exist.');
    }

    /**
     * Finds the contact model or throws 404.
     */
    protected function findContact(int $id): CustomerContact
    {
        if (($model = CustomerContact::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested contact does not exist.');
    }

    /**
     * Finds the address model or throws 404.
     */
    protected function findAddress(int $id): CustomerAddress
    {
        if (($model = CustomerAddress::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested address does not exist.');
    }

    /**
     * Returns the current authenticated user id (created_by/updated_by).
     */
    private function currentUserId(): int
    {
        return (int) Yii::$app->user->id;
    }
}
