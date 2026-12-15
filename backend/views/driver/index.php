<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

use backend\assets\AppAsset;
use common\models\Driver;
use yii\bootstrap5\Html;
use yii\grid\GridView;
AppAsset::register($this);
$this->title = 'Drivers';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Drivers</h5>
        <?= Html::a('Add Driver', ['create'], ['class' => 'btn btn-light btn-sm']) ?>
    </div>
    <div class="card-body">
        <div class="table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => null,
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],
                'driver_code',
                'license_number',
                [
                    'attribute' => 'vehicle_type',
                    'format' => 'html',
                    'value' => function (Driver $model) {
                        $options = Driver::getVehicleTypeOptions();
                        return Html::tag('span', $options[$model->vehicle_type] ?? $model->vehicle_type, ['class' => 'badge bg-info text-dark']);
                    },
                ],
                [
                    'attribute' => 'max_active_deliveries',
                    'value' => function (Driver $model) {
                        return (int) $model->getEffectiveCapacity();
                    },
                ],
                [
                    'attribute' => 'active_load',
                    'format' => 'html',
                    'value' => function (Driver $model) {
                        $count = (int) $model->getActiveDeliveryCount();
                        $cap = (int) $model->getEffectiveCapacity();
                        $class = $count >= $cap ? 'bg-danger' : ($count > 0 ? 'bg-warning text-dark' : 'bg-success');
                        return Html::tag('span', $count . ' / ' . $cap, ['class' => 'badge ' . $class]);
                    },
                ],
                [
                    'attribute' => 'user.username',
                    'label' => 'User',
                    'value' => fn (Driver $m): string => $m->user ? $m->user->username : '—',
                ],
                [
                    'attribute' => 'availability',
                    'format' => 'html',
                    'value' => function (Driver $model) {
                        $map = [Driver::AVAILABILITY_UNAVAILABLE => 'Unavailable', Driver::AVAILABILITY_AVAILABLE => 'Available', Driver::AVAILABILITY_ON_DELIVERY => 'On delivery'];
                        $class = $model->availability === Driver::AVAILABILITY_AVAILABLE ? 'bg-success' : ($model->availability === Driver::AVAILABILITY_ON_DELIVERY ? 'bg-warning text-dark' : 'bg-secondary');
                        return Html::tag('span', $map[$model->availability] ?? $model->availability, ['class' => 'badge ' . $class]);
                    },
                ],
                [
                    'attribute' => 'status',
                    'format' => 'html',
                    'value' => function (Driver $model) {
                        $class = $model->status === Driver::STATUS_ACTIVE ? 'bg-success' : 'bg-secondary';
                        return Html::tag('span', Driver::STATUS_MAP[$model->status] ?? $model->status, ['class' => 'badge ' . $class]);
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
                                'data' => ['confirm' => "Delete driver \"{$model->driver_code}\"?", 'method' => 'post'],
                            ]);
                        },
                    ],
                ],
            ],
        ]) ?>
            </div>
    </div>
</div>
