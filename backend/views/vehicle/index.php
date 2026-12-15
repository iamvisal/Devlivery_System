<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

use backend\assets\AppAsset;
use common\models\Vehicle;
use yii\bootstrap5\Html;
use yii\grid\GridView;

AppAsset::register($this);
$this->title = 'Vehicles';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Vehicles</h5>
        <?= Html::a('Add Vehicle', ['create'], ['class' => 'btn btn-light btn-sm']) ?>
    </div>
    <div class="card-body">
        <div class="table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => null,
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],
                'vehicle_code',
                'plate_number',
                'make',
                'model',
                'year',
                'vehicle_type',
                'max_weight_kg',
                [
                    'attribute' => 'status',
                    'format' => 'html',
                    'value' => function (Vehicle $model) {
                        $class = $model->status === Vehicle::STATUS_ACTIVE ? 'bg-success' : 'bg-secondary';
                        return Html::tag('span', Vehicle::STATUS_MAP[$model->status] ?? $model->status, ['class' => 'badge ' . $class]);
                    },
                ],
                'created_at:datetime',
                [
                    'class' => 'yii\grid\ActionColumn',
                    'template' => '{view} {update} {delete}',
                    'buttons' => [
                        'delete' => function ($url, $model) {
                            return Html::a('Delete', $url, [
                                'class' => 'dropdown-item text-danger',
                                'data' => ['confirm' => "Delete vehicle \"{$model->vehicle_code}\"?", 'method' => 'post'],
                            ]);
                        },
                    ],
                ],
            ],
        ]) ?>
            </div>
    </div>
</div>
