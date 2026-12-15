<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Order $order */
/** @var common\models\Delivery|null $delivery */
/** @var common\models\OrderItem[] $items */
/** @var common\models\OrderAddress[] $addresses */
/** @var bool $isGuest */

use common\models\Delivery;
use common\models\Order;
use common\models\OrderAddress;
use common\widgets\MoneyDisplayWidget;
use common\widgets\StatusBadgeWidget;
use common\widgets\TrackingTimelineWidget;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Order details') . ' - ' . Html::encode($order->order_number);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'My orders'), 'url' => ['/customer/orders']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="kd-panel p-4 mb-4">
    <div class="kd-panel-header d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1"><?= Yii::t('app', 'Order details') ?></h2>
            <div class="font-mono-tabular fw-bold small text-muted"><?= Html::encode($order->order_number) ?></div>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="badge <?= StatusBadgeWidget::orderStatusClass((int) $order->status) ?>">
                <?= Html::encode(Order::STATUS_MAP[(int) $order->status] ?? '?') ?>
            </span>
            <a class="btn btn-outline-primary btn-sm" href="<?= Url::to(['/track', 't' => $order->tracking_number]) ?>">
                <i class="bi bi-search me-1"></i><?= Yii::t('app', 'Track') ?>
            </a>
            <?php if ($delivery !== null): ?>
                <a class="btn btn-primary btn-sm" href="<?= Url::to(['/checkout/pay', 'order_id' => $order->id]) ?>">
                    <?= Yii::t('app', 'Pay / Checkout') ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-4">
            <div class="border rounded-3 p-3 h-100">
                <div class="fw-semibold small mb-2"><?= Yii::t('app', 'Order') ?></div>
                <div class="mb-1"><span class="text-muted small"><?= Yii::t('app', 'Tracking') ?>:</span> <span class="font-mono-tabular"><?= Html::encode($order->tracking_number) ?></span></div>
                <div class="mb-1"><span class="text-muted small"><?= Yii::t('app', 'Status') ?>:</span> <?= Html::encode(Order::STATUS_MAP[(int) $order->status] ?? '?') ?></div>
                <div class="mb-1"><span class="text-muted small"><?= Yii::t('app', 'Currency') ?>:</span> <?= Html::encode($order->currency) ?></div>
                <div class="mb-1"><span class="text-muted small"><?= Yii::t('app', 'Pays') ?>:</span>
                    <span class="badge text-bg-secondary small">
                        <?= Html::encode(Order::PAYMENT_RESPONSIBILITY_MAP[$order->payment_responsibility] ?? 'Sender') ?>
                    </span>
                </div>
                <div class="mb-1"><span class="text-muted small"><?= Yii::t('app', 'Total') ?>:</span>
                    <span class="fw-bold font-mono-tabular">
                        <?php if (($order->currency ?? 'USD') === 'USD'): ?>
                            <?= MoneyDisplayWidget::widget(['amount' => (float) $order->total_amount]) ?>
                        <?php else: ?>
                            <?= Yii::$app->formatter->asCurrency((float) $order->total_amount, $order->currency) ?>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="mb-1"><span class="text-muted small"><?= Yii::t('app', 'Created') ?>:</span>
                    <?= Yii::$app->formatter->asDatetime($order->created_at, 'php:M j, Y H:i') ?>
                </div>
                <?php if ($delivery !== null): ?>
                    <div class="mt-3 pt-3 border-top">
                        <div class="fw-semibold small mb-2"><?= Yii::t('app', 'Delivery') ?></div>
                        <div class="font-mono-tabular fw-bold small mb-1"><?= Html::encode($delivery->delivery_code) ?></div>
                        <div class="mb-2"><?= StatusBadgeWidget::widget(['status' => (int) $delivery->status]) ?></div>
                        <a class="btn btn-outline-primary btn-sm w-100" href="<?= Url::to(['/checkout/pay', 'order_id' => $order->id]) ?>"><?= Yii::t('app', 'Open checkout') ?></a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="border rounded-3 p-3 h-100">
                <div class="fw-semibold small mb-2"><?= Yii::t('app', 'Items') ?></div>
                <?php if ($items === []): ?>
                    <div class="text-muted small"><?= Yii::t('app', 'No items.') ?></div>
                <?php else: ?>
                    <ul class="mb-0 small ps-3">
                    <?php foreach ($items as $item): ?>
                        <li class="mb-2 d-flex justify-content-between gap-2">
                            <span><?= Html::encode($item->product_name) ?> &times; <?= (int) $item->quantity ?></span>
                            <span class="text-muted font-mono-tabular text-nowrap">
                                <?php if (($order->currency ?? 'USD') === 'USD'): ?>
                                    <?= MoneyDisplayWidget::widget(['amount' => (float) $item->unit_price, 'compact' => true]) ?>
                                <?php else: ?>
                                    <?= Yii::$app->formatter->asCurrency((float) $item->unit_price, $order->currency) ?>
                                <?php endif; ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="border rounded-3 p-3 h-100">
                <div class="fw-semibold small mb-2"><?= Yii::t('app', 'Addresses') ?></div>
                <?php
                $pickup = null;
                $dropoff = null;
                foreach ($addresses as $addr) {
                    if ($addr->address_type === OrderAddress::TYPE_PICKUP) {
                        $pickup = $addr;
                    } elseif ($addr->address_type === OrderAddress::TYPE_DELIVERY) {
                        $dropoff = $addr;
                    }
                }
                ?>
                <div class="mb-3">
                    <div class="text-muted small"><?= Yii::t('app', 'Pickup') ?></div>
                    <div class="fw-semibold small"><?= Html::encode($pickup?->address_text ?? Yii::t('app', 'Not available')) ?></div>
                </div>
                <div>
                    <div class="text-muted small"><?= Yii::t('app', 'Dropoff') ?></div>
                    <div class="fw-semibold small"><?= Html::encode($dropoff?->address_text ?? Yii::t('app', 'Not available')) ?></div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($delivery !== null): ?>
        <div class="mt-4 pt-3 border-top">
            <?= TrackingTimelineWidget::widget([
                'steps' => TrackingTimelineWidget::fromDelivery($delivery),
                'title' => Yii::t('app', 'Delivery timeline'),
            ]) ?>
        </div>
    <?php endif; ?>
</div>
