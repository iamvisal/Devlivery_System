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
 * Pricing rule management for the admin tier.
 *
 * Global CRUD of per-zone pricing rules (`base_fee`, `per_km`, `time`,
 * `volume`) used by `common\services\PricingService` to calculate delivery
 * fees.
 */
class PricingRuleController extends Controller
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
                    'toggle' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all pricing rules.
     */
    public function actionIndex()
    {
        $query = PricingRule::find()->with(['zone']);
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
     * Displays a single pricing rule.
     */
    public function actionView(int $id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new pricing rule.
     */
    public function actionCreate()
    {
        $model = new PricingRule();
        $zones = DeliveryZone::find()->andWhere(['status' => DeliveryZone::STATUS_ACTIVE])->all();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $model->created_by = Yii::$app->user->id;
            $model->created_at = gmdate('Y-m-d H:i:s');
            $model->updated_at = gmdate('Y-m-d H:i:s');
            if ($model->save(false)) {
                Yii::$app->session->setFlash('success', 'Pricing rule created.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'zones' => $zones,
        ]);
    }

    /**
     * Updates an existing pricing rule.
     */
    public function actionUpdate(int $id)
    {
        $model = $this->findModel($id);
        $zones = DeliveryZone::find()->andWhere(['status' => DeliveryZone::STATUS_ACTIVE])->all();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Pricing rule updated.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
            'zones' => $zones,
        ]);
    }

    /**
     * Deletes a pricing rule.
     */
    public function actionDelete(int $id)
    {
        $model = $this->findModel($id);
        $model->delete();
        Yii::$app->session->setFlash('success', 'Pricing rule deleted.');

        return $this->redirect(['index']);
    }

    /**
     * Toggle a rule active / inactive.
     */
    public function actionToggle(int $id)
    {
        $model = $this->findModel($id);
        $model->is_active = $model->is_active === PricingRule::IS_ACTIVE ? PricingRule::IS_INACTIVE : PricingRule::IS_ACTIVE;
        if ($model->save(false)) {
            Yii::$app->session->setFlash('success', 'Rule ' . ($model->is_active === PricingRule::IS_ACTIVE ? 'activated' : 'deactivated') . '.');
        } else {
            Yii::$app->session->setFlash('error', 'Failed to toggle rule.');
        }

        return $this->redirect(['index']);
    }

    protected function findModel(int $id): PricingRule
    {
        if (($model = PricingRule::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested pricing rule does not exist.');
    }
}
