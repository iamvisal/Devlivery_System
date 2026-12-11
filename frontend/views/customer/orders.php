<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Order[] $orders */
/** @var common\models\Customer|null $customer */

use common\models\Order;
use common\models\Delivery;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'My orders');
$this->params['breadcrumbs'][] = $this->title;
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
        <div class="alert alert-info text-center">
            <?= Yii::t('app', 'You have no orders yet.') ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                <tr>
                    <th><?= Yii::t('app', 'Order') ?></th>
                    <th><?= Yii::t('app', 'Tracking') ?></th>
                    <th><?= Yii::t('app', 'Status') ?></th>
                    <th><?= Yii::t('app', 'Total') ?></th>
                    <th class="text-end"><?= Yii::t('app', 'Action') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td class="font-mono-tabular fw-semibold small"><?= Html::encode($order->order_number) ?></td>
                        <td class="font-mono-tabular fw-semibold small"><?= Html::encode($order->tracking_number) ?></td>
                        <td>
                            <span class="badge text-bg-<?= in_array((int) ($order->delivery?->status ?? 0), [Delivery::STATUS_DELIVERED], true) ? 'success' : 'primary' ?>">
                                <?= Html::encode(Order::STATUS_MAP[(int) $order->status] ?? '?') ?>
                            </span>
                        </td>
                        <td class="font-mono-tabular small">
                            <?= Yii::$app->formatter->asCurrency((float) $order->total_amount, $order->currency) ?>
                        </td>
                        <td class="text-end">
                            <a class="btn btn-outline-primary btn-sm" href="<?= Url::to(['/customer/view', 'id' => $order->id]) ?>">
                                <?= Yii::t('app', 'View') ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
