<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Order[] $orders */
/** @var common\models\Customer|null $customer */

use common\models\Order;
use common\widgets\DataTableWidget;
use common\widgets\EmptyStateWidget;
use common\widgets\MoneyDisplayWidget;
use common\widgets\StatusBadgeWidget;
use yii\data\ArrayDataProvider;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'My orders');
$this->params['breadcrumbs'][] = $this->title;

$dataProvider = new ArrayDataProvider([
    'allModels' => $orders,
    'pagination' => false,
    'sort' => false,
]);
?>
<div class="kd-panel p-4 mb-4">
    <div class="kd-panel-header d-flex justify-content-between align-items-center">
        <h2 class="h5 fw-bold mb-0"><?= Yii::t('app', 'My orders') ?></h2>
        <a class="btn btn-outline-primary btn-sm" href="<?= Url::to(['/customer/dashboard']) ?>">
            <?= Yii::t('app', 'Back to dashboard') ?>
        </a>
    </div>

    <?php if ($customer === null): ?>
        <div class="alert alert-info text-center">
            <?= Yii::t('app', 'No customer record is linked to this account.') ?>
        </div>
    <?php elseif ($orders === []): ?>
        <?= EmptyStateWidget::widget([
            'icon' => 'bi-inbox',
            'message' => Yii::t('app', 'You have no orders yet.'),
            'action' => [
                'label' => Yii::t('app', 'Create an order'),
                'url' => Url::to(['/site/index']),
            ],
        ]) ?>
    <?php else: ?>
        <?= DataTableWidget::widget([
            'dataProvider' => $dataProvider,
            'tableId' => 'customerOrdersTable',
            'searchPlaceholder' => Yii::t('app', 'Search orders …'),
            'emptyMessage' => Yii::t('app', 'You have no orders yet.'),
            'emptyHint' => Yii::t('app', 'Log in to see all of your past orders.'),
            'emptyAction' => [
                'label' => Yii::t('app', 'Create an order'),
                'url' => Url::to(['/site/index']),
            ],
            'columns' => [
                [
                    'attribute' => 'order_number',
                    'label' => Yii::t('app', 'Order'),
                    'format' => 'html',
                    'value' => function (Order $order) {
                        return '<span class="font-mono-tabular fw-semibold small text-dark">' . Html::encode($order->order_number) . '</span>';
                    },
                ],
                [
                    'attribute' => 'tracking_number',
                    'label' => Yii::t('app', 'Tracking'),
                    'format' => 'html',
                    'value' => function (Order $order) {
                        return '<span class="font-mono-tabular fw-semibold small text-dark">' . Html::encode($order->tracking_number) . '</span>';
                    },
                ],
                [
                    'attribute' => 'status',
                    'label' => Yii::t('app', 'Status'),
                    'format' => 'html',
                    'value' => function (Order $order) {
                        return '<span class="badge ' . StatusBadgeWidget::orderStatusClass((int) $order->status) . '">'
                            . Html::encode(Order::STATUS_MAP[(int) $order->status] ?? '?') . '</span>';
                    },
                ],
                [
                    'attribute' => 'total_amount',
                    'label' => Yii::t('app', 'Total'),
                    'format' => 'html',
                    'value' => function (Order $order) {
                        return MoneyDisplayWidget::widget(['amount' => (float) $order->total_amount, 'compact' => true]);
                    },
                ],
                [
                    'attribute' => 'id',
                    'label' => Yii::t('app', 'Action'),
                    'format' => 'html',
                    'value' => function (Order $order) {
                        return Html::a(Yii::t('app', 'View'), ['/customer/view', 'id' => $order->id], [
                            'class' => 'btn btn-outline-primary btn-sm',
                        ]);
                    },
                ],
            ],
        ]) ?>
    <?php endif; ?>
</div>
