<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

use backend\assets\AppAsset;
use common\models\Order;
use yii\bootstrap5\Html;
use yii\grid\GridView;

AppAsset::register($this);
$this->title = 'Orders';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Orders</h5>
        <?= Html::a('Create Order', ['create'], ['class' => 'btn btn-light btn-sm']) ?>
    </div>
    <div class="card-body">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => null,
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],
                'order_number',
                'tracking_number',
                'customer.name',
                [
                    'attribute' => 'status',
                    'format' => 'html',
                    'value' => function (Order $model) {
                        $map = Order::STATUS_MAP;
                        $classes = [10 => 'bg-secondary', 20 => 'bg-info', 30 => 'bg-info', 40 => 'bg-primary', 50 => 'bg-warning text-dark', 60 => 'bg-success', 70 => 'bg-danger', 80 => 'bg-warning text-dark', 90 => 'bg-danger'];
                        $class = $classes[$model->status] ?? 'bg-secondary';
                        return Html::tag('span', $map[$model->status] ?? $model->status, ['class' => 'badge ' . $class]);
                    },
                ],
                'currency',
                [
                    'attribute' => 'total_amount',
                    'format' => 'html',
                    'value' => function (Order $model) {
                        return $model->currency . ' ' . number_format((float)$model->total_amount, 2);
                    },
                ],
                'created_at:datetime',
                [
                    'class' => 'yii\grid\ActionColumn',
                    'template' => '{view} {confirm} {delete}',
                    'buttons' => [
                        'confirm' => function ($url, $model) {
                            if ($model->status !== Order::STATUS_PENDING) {
                                return '';
                            }
                            return Html::a('Confirm', ['confirm', 'id' => $model->id], [
                                'class' => 'dropdown-item',
                                'data' => ['confirm' => 'Confirm this order and create a delivery?', 'method' => 'post'],
                            ]);
                        },
                        'delete' => function ($url, $model) {
                            if ($model->status !== Order::STATUS_PENDING) {
                                return '';
                            }
                            return Html::a('Delete', $url, [
                                'class' => 'dropdown-item text-danger',
                                'data' => ['confirm' => 'Delete this order?', 'method' => 'post'],
                            ]);
                        },
                    ],
                ],
            ],
        ]) ?>
    </div>
</div>
