<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\DeliveryZone;
use common\models\PricingRule;
use common\models\User;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Delivery zone management for the admin tier.
 *
 * CRUD for geographic delivery zones with base pricing and per-zone pricing
 * rules.
 */
class DeliveryZoneController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['manageOrders'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'rule-delete' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all delivery zones.
     */
    public function actionIndex()
    {
        $query = DeliveryZone::find()->with(['createdBy', 'pricingRules']);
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
     * Displays a single zone with its pricing rules.
     */
    public function actionView(int $id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new delivery zone.
     */
    public function actionCreate()
    {
        $model = new DeliveryZone();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $model->created_by = Yii::$app->user->id;
            $model->created_at = gmdate('Y-m-d H:i:s');
            $model->updated_at = gmdate('Y-m-d H:i:s');
            if ($model->save(false)) {
                Yii::$app->session->setFlash('success', 'Delivery zone created.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing zone.
     */
    public function actionUpdate(int $id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Delivery zone updated.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes a delivery zone.
     */
    public function actionDelete(int $id)
    {
        $model = $this->findModel($id);
        $model->delete();
        Yii::$app->session->setFlash('success', 'Delivery zone deleted.');

        return $this->redirect(['index']);
    }

    /**
     * Adds a pricing rule to a zone.
     */
    public function actionRuleCreate(int $zoneId)
    {
        $zone = $this->findModel($zoneId);
        $model = new PricingRule();
        $model->zone_id = $zone->id;
        $model->currency = $zone->currency;
        $model->is_active = PricingRule::IS_ACTIVE;

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $model->created_by = Yii::$app->user->id;
            $model->created_at = gmdate('Y-m-d H:i:s');
            $model->updated_at = gmdate('Y-m-d H:i:s');
            if ($model->save(false)) {
                Yii::$app->session->setFlash('success', 'Pricing rule added.');
                return $this->redirect(['view', 'id' => $zone->id]);
            }
        }

        return $this->render('_rule_form', [
            'model' => $model,
            'zone' => $zone,
        ]);
    }

    /**
     * Deletes a pricing rule.
     */
    public function actionRuleDelete(int $id)
    {
        $rule = $this->findRule($id);
        $zoneId = $rule->zone_id;
        $rule->delete();
        Yii::$app->session->setFlash('success', 'Pricing rule deleted.');

        return $this->redirect(['view', 'id' => $zoneId]);
    }

    protected function findModel(int $id): DeliveryZone
    {
        if (($model = DeliveryZone::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested delivery zone does not exist.');
    }

    protected function findRule(int $id): PricingRule
    {
        if (($model = PricingRule::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested pricing rule does not exist.');
    }
}
