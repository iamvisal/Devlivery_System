<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

use common\models\Order;
use common\widgets\MoneyDisplayWidget;
use common\widgets\StatusBadgeWidget;
use yii\bootstrap5\Html;
use yii\grid\GridView;

$this->title = Yii::t('app', 'Orders');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm border-0 sr-card">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <h5 class="mb-0"><?= Html::encode($this->title) ?></h5>
        <?= Html::a(Yii::t('app', 'Create Order'), ['create'], ['class' => 'btn btn-light btn-sm']) ?>
    </div>
    <div class="card-body">
        <div class="table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => null,
            'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],
                'order_number',
                'tracking_number',
                [
                    'attribute' => 'customer.name',
                    'label' => Yii::t('app', 'Customer'),
                ],
                [
                    'attribute' => 'status',
                    'format' => 'raw',
                    'label' => Yii::t('app', 'Status'),
                    'value' => static function (Order $model): string {
                        $map = Order::STATUS_MAP;
                        $class = StatusBadgeWidget::orderStatusClass((int) $model->status);
                        return Html::tag('span', Yii::t('app', (string) ($map[$model->status] ?? $model->status)), ['class' => 'badge rounded-pill ' . $class]);
                    },
                ],
                [
                    'attribute' => 'currency',
                    'label' => Yii::t('app', 'Currency'),
                ],
                [
                    'attribute' => 'total_amount',
                    'format' => 'raw',
                    'label' => Yii::t('app', 'Total'),
                    'value' => static function (Order $model): string {
                        if (($model->currency ?? 'USD') === 'USD') {
                            return MoneyDisplayWidget::widget(['amount' => (float) $model->total_amount, 'compact' => true]);
                        }
                        return Html::encode((string) $model->currency . ' ' . number_format((float) $model->total_amount, 2));
                    },
                ],
                [
                    'attribute' => 'created_at',
                    'label' => Yii::t('app', 'Created'),
                    'format' => 'datetime',
                ],
                [
                    'class' => 'yii\grid\ActionColumn',
                    'header' => Yii::t('app', 'Actions'),
                    'contentOptions' => ['class' => 'text-nowrap'],
                    'template' => '{view} {confirm} {delete}',
                    'buttons' => [
                        'view' => static fn($url) => Html::a(Yii::t('app', 'View'), $url, ['class' => 'btn btn-sm btn-outline-secondary me-1 mb-1']),
                        'confirm' => static function ($url, Order $model): string {
                            if ((int) $model->status !== Order::STATUS_PENDING) {
                                return '';
                            }
                            return Html::a(Yii::t('app', 'Confirm'), ['confirm', 'id' => $model->id], [
                                'class' => 'btn btn-sm btn-outline-primary me-1 mb-1',
                                'data' => ['confirm' => Yii::t('app', 'Confirm this order and create a delivery?'), 'method' => 'post'],
                            ]);
                        },
                        'delete' => static function ($url, Order $model): string {
                            if ((int) $model->status !== Order::STATUS_PENDING) {
                                return '';
                            }
                            return Html::a(Yii::t('app', 'Delete'), $url, [
                                'class' => 'btn btn-sm btn-outline-danger mb-1',
                                'data' => ['confirm' => Yii::t('app', 'Delete this order?'), 'method' => 'post'],
                            ]);
                        },
                    ],
                ],
            ],
        ]) ?>
        </div>
    </div>
</div>
