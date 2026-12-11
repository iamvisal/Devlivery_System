<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Order[] $orders */
/** @var common\models\Order|null $guestOrder */
/** @var bool $isGuest */

use common\models\Order;
use common\widgets\EmptyStateWidget;
use common\widgets\MoneyDisplayWidget;
use common\widgets\StatusBadgeWidget;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'My account');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="kd-panel p-4 mb-4">
    <div class="kd-panel-header d-flex justify-content-between align-items-center">
        <h2 class="h5 fw-bold mb-0"><?= Yii::t('app', 'My account') ?></h2>
        <?php if ($isGuest): ?>
            <a class="btn btn-outline-primary btn-sm" href="<?= Url::to(['/site/login']) ?>">
                <?= Yii::t('app', 'Log in to see all orders') ?>
            </a>
        <?php endif; ?>
    </div>

    <?php if ($isGuest && $guestOrder === null): ?>
        <div class="alert alert-info text-center">
            <?= Yii::t('app', 'You are viewing as a guest. Use your order tracking link to unlock a specific order, or log in to see all your orders.') ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <?php if ($guestOrder !== null): ?>
            <div class="col-12">
                <div class="border rounded-3 p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold small"><?= Yii::t('app', 'Guest order (unlocked)') ?></span>
                        <a class="btn btn-sm btn-outline-primary" href="<?= Url::to(['/customer/view', 'id' => $guestOrder->id]) ?>">
                            <?= Yii::t('app', 'View details') ?>
                        </a>
                    </div>
                    <div class="font-mono-tabular fw-bold small"><?= Html::encode($guestOrder->order_number) ?></div>
                    <div class="small text-muted"><?= Html::encode($guestOrder->tracking_number) ?></div>
                    <div class="badge <?= StatusBadgeWidget::orderStatusClass((int) $guestOrder->status) ?>">
                        <?= Html::encode(Order::STATUS_MAP[(int) $guestOrder->status] ?? '?') ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php foreach ($orders as $order): ?>
            <div class="col-md-6 col-lg-4">
                <div class="kd-panel h-100">
                    <div class="font-mono-tabular fw-bold small mb-1"><?= Html::encode($order->order_number) ?></div>
                    <div class="small text-muted mb-2"><?= Html::encode($order->tracking_number) ?></div>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge <?= StatusBadgeWidget::orderStatusClass((int) $order->status) ?>">
                            <?= Html::encode(Order::STATUS_MAP[(int) $order->status] ?? '?') ?>
                        </span>
                        <span class="text-dark fw-medium font-mono-tabular">
                            <?php if (($order->currency ?? 'USD') === 'USD'): ?>
                                <?= MoneyDisplayWidget::widget(['amount' => (float) $order->total_amount]) ?>
                            <?php else: ?>
                                <?= Yii::$app->formatter->asCurrency((float) $order->total_amount, $order->currency) ?>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="mt-auto">
                        <a class="btn btn-outline-primary btn-sm w-100" href="<?= Url::to(['/customer/view', 'id' => $order->id]) ?>">
                            <?= Yii::t('app', 'View details') ?>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if ($orders === [] && $guestOrder === null): ?>
            <div class="col-12">
                <?= EmptyStateWidget::widget([
                    'icon' => 'bi-inbox',
                    'message' => Yii::t('app', 'No orders yet.'),
                    'hint' => $isGuest ? Yii::t('app', 'Log in to see all of your past orders.') : null,
                ]) ?>
            </div>
        <?php endif; ?>
    </div>
</div>
