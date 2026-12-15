<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

use backend\assets\AppAsset;
use common\models\DeliveryZone;
use yii\bootstrap5\Html;
use yii\grid\GridView;

AppAsset::register($this);
$this->title = 'Delivery Zones';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Delivery Zones</h5>
        <?= Html::a('Add Zone', ['create'], ['class' => 'btn btn-light btn-sm']) ?>
    </div>
    <div class="card-body">
        <div class="table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => null,
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],
                'zone_code',
                'name',
                'description',
                [
                    'attribute' => 'base_fee',
                    'format' => 'html',
                    'value' => function (DeliveryZone $model) {
                        return $model->currency . ' ' . number_format((float)$model->base_fee, 2);
                    },
                ],
                'currency',
                [
                    'attribute' => 'min_per_km',
                    'format' => 'html',
                    'value' => function (DeliveryZone $model) {
                        return $model->min_per_km !== null ? number_format((float)$model->min_per_km, 2) : '—';
                    },
                ],
                [
                    'attribute' => 'status',
                    'format' => 'html',
                    'value' => function (DeliveryZone $model) {
                        $class = $model->status === DeliveryZone::STATUS_ACTIVE ? 'bg-success' : 'bg-secondary';
                        return Html::tag('span', DeliveryZone::STATUS_MAP[$model->status] ?? $model->status, ['class' => 'badge ' . $class]);
                    },
                ],
                [
                    'class' => 'yii\grid\ActionColumn',
                    'template' => '{view} {update} {delete}',
                    'buttons' => [
                        'delete' => function ($url, $model) {
                            return Html::a('Delete', $url, [
                                'class' => 'dropdown-item text-danger',
                                'data' => ['confirm' => "Delete zone \"{$model->name}\"?", 'method' => 'post'],
                            ]);
                        },
                    ],
                ],
            ],
        ]) ?>
            </div>
    </div>
</div>
