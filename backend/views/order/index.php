<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

use backend\assets\AppAsset;
use common\models\Order;
use common\widgets\MoneyDisplayWidget;
use common\widgets\StatusBadgeWidget;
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
                        $class = StatusBadgeWidget::orderStatusClass((int) $model->status);
                        return Html::tag('span', $map[$model->status] ?? $model->status, ['class' => 'badge ' . $class]);
                    },
                ],
                'currency',
                [
                    'attribute' => 'total_amount',
                    'format' => 'html',
                    'value' => function (Order $model) {
                        if (($model->currency ?? 'USD') === 'USD') {
                            return MoneyDisplayWidget::widget(['amount' => (float) $model->total_amount, 'compact' => true]);
                        }
                        return $model->currency . ' ' . number_format((float) $model->total_amount, 2);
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
