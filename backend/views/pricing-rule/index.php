<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

use backend\assets\AppAsset;
use common\models\DeliveryZone;
use common\models\PricingRule;
use yii\bootstrap5\Html;
use yii\grid\GridView;

AppAsset::register($this);
$this->title = 'Pricing Rules';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Pricing Rules</h5>
        <?= Html::a('Add Rule', ['create'], ['class' => 'btn btn-light btn-sm']) ?>
    </div>
    <div class="card-body">
        <div class="table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => null,
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],
                [
                    'attribute' => 'zone.name',
                    'label' => 'Zone',
                    'value' => function (PricingRule $model) {
                        return $model->zone ? $model->zone->zone_code . ' — ' . $model->zone->name : '—';
                    },
                ],
                'rule_type',
                [
                    'attribute' => 'rate',
                    'format' => 'html',
                    'value' => function (PricingRule $model) {
                        return $model->currency . ' ' . number_format((float)$model->rate, 2);
                    },
                ],
                'currency',
                [
                    'attribute' => 'min_value',
                    'format' => 'html',
                    'value' => function (PricingRule $model) {
                        return $model->min_value !== null ? number_format((float)$model->min_value, 2) : '—';
                    },
                ],
                [
                    'attribute' => 'max_value',
                    'format' => 'html',
                    'value' => function (PricingRule $model) {
                        return $model->max_value !== null ? number_format((float)$model->max_value, 2) : '—';
                    },
                ],
                [
                    'attribute' => 'is_active',
                    'format' => 'html',
                    'value' => function (PricingRule $model) {
                        $class = $model->is_active === PricingRule::IS_ACTIVE ? 'bg-success' : 'bg-secondary';
                        return Html::tag('span', $model->is_active === PricingRule::IS_ACTIVE ? 'Yes' : 'No', ['class' => 'badge ' . $class]);
                    },
                ],
                'valid_from:date',
                'valid_until:date',
                'created_at:datetime',
                [
                    'class' => 'yii\grid\ActionColumn',
                    'template' => '{view} {update} {delete} {toggle}',
                    'buttons' => [
                        'toggle' => function ($url, $model) {
                            $label = $model->is_active === PricingRule::IS_ACTIVE ? 'Deactivate' : 'Activate';
                            return Html::a($label, $url, [
                                'class' => 'dropdown-item',
                                'data' => ['confirm' => "{$label} this pricing rule?", 'method' => 'post'],
                            ]);
                        },
                        'delete' => function ($url, $model) {
                            return Html::a('Delete', $url, [
                                'class' => 'dropdown-item text-danger',
                                'data' => ['confirm' => 'Delete this pricing rule?', 'method' => 'post'],
                            ]);
                        },
                    ],
                ],
            ],
        ]) ?>
            </div>
    </div>
</div>
