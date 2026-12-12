<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var array $stats */
/** @var common\models\Order[] $recentOrders */
/** @var common\models\Delivery[] $activeDeliveries */
/** @var common\models\Delivery[] $latestDeliveries */
/** @var array $latestLocations */
/** @var array<string, int> $orderStatusCounts */
/** @var array<string, int> $deliveryStatusCounts */
/** @var array<string, array{count: int, amount: float}> $paymentSummary */
/** @var common\models\Notification[] $recentNotifications */

use common\enums\DeliveryStatus;
use common\enums\NotificationType;
use common\enums\PaymentStatus;
use yii\bootstrap5\Html;
use yii\helpers\Json;
use yii\helpers\Url;

$this->title = 'Dashboard';

$cards = [
    ['label' => 'Orders today', 'value' => number_format($stats['ordersToday']), 'icon' => 'bi-receipt', 'tone' => 'primary', 'url' => ['/order/index'], 'permission' => 'orders.view'],
    ['label' => 'Pending orders', 'value' => number_format($stats['pendingOrders']), 'icon' => 'bi-hourglass-split', 'tone' => 'warning', 'url' => ['/order/index', 'status' => \common\enums\OrderStatus::PENDING], 'permission' => 'orders.view'],
    ['label' => 'Active deliveries', 'value' => number_format($stats['activeDeliveries']), 'icon' => 'bi-truck', 'tone' => 'info', 'url' => ['/delivery/index'], 'permission' => 'deliveries.view'],
    ['label' => 'Awaiting assignment', 'value' => number_format($stats['unassignedDeliveries']), 'icon' => 'bi-person-plus', 'tone' => 'danger', 'url' => ['/delivery/index', 'status' => 'pending'], 'permission' => 'deliveries.view'],
    ['label' => 'Available drivers', 'value' => number_format($stats['availableDrivers']), 'icon' => 'bi-person-badge', 'tone' => 'success', 'url' => ['/driver/index'], 'permission' => 'drivers.view'],
    ['label' => 'Customers', 'value' => number_format($stats['customers']), 'icon' => 'bi-people', 'tone' => 'neutral', 'url' => ['/customer/index'], 'permission' => 'customers.view'],
];

$canViewOrders = Yii::$app->user->can('orders.view');
$canViewDeliveries = Yii::$app->user->can('deliveries.view');
$canViewGps = Yii::$app->user->can('gps.view');
$canViewNotifications = Yii::$app->user->can('notifications.view');
$canViewPayments = Yii::$app->user->can('payments.view');
$canViewReports = Yii::$app->user->can('reports.view');

$totalOrders = array_sum($orderStatusCounts);
$totalDeliveries = array_sum($deliveryStatusCounts);
$pendingDeliveries = (int) ($deliveryStatusCounts[DeliveryStatus::PENDING] ?? 0);
$inProgressDeliveries = (int) ($deliveryStatusCounts[DeliveryStatus::ASSIGNED] ?? 0)
    + (int) ($deliveryStatusCounts[DeliveryStatus::PICKED_UP] ?? 0)
    + (int) ($deliveryStatusCounts[DeliveryStatus::IN_TRANSIT] ?? 0);
$deliveredDeliveries = (int) ($deliveryStatusCounts[DeliveryStatus::DELIVERED] ?? 0);
$exceptionDeliveries = (int) ($deliveryStatusCounts[DeliveryStatus::FAILED] ?? 0)
    + (int) ($deliveryStatusCounts[DeliveryStatus::RETURNED] ?? 0);

$paidStats = $paymentSummary[PaymentStatus::PAID] ?? ['count' => 0, 'amount' => 0.0];
$pendingStats = $paymentSummary[PaymentStatus::PENDING] ?? ['count' => 0, 'amount' => 0.0];
$refundedStats = $paymentSummary[PaymentStatus::REFUNDED] ?? ['count' => 0, 'amount' => 0.0];
$collectionBase = (float) $paidStats['amount'] + (float) $pendingStats['amount'];
$paidPercent = $collectionBase > 0 ? ((float) $paidStats['amount'] / $collectionBase) * 100 : 0.0;

$donutStyle = '';
if ($totalDeliveries > 0) {
    $segmentPending = $pendingDeliveries / $totalDeliveries * 100;
    $segmentActive = $segmentPending + ($inProgressDeliveries / $totalDeliveries * 100);
    $segmentDelivered = $segmentActive + ($deliveredDeliveries / $totalDeliveries * 100);
    $donutStyle = sprintf(
        'background: conic-gradient(#F5A623 0 %.2F%%, #315CF5 %.2F%% %.2F%%, #16A36A %.2F%% %.2F%%, #E5484D %.2F%% 100%%);',
        $segmentPending,
        $segmentPending,
        $segmentActive,
        $segmentActive,
        $segmentDelivered,
        $segmentDelivered,
    );
}

$hasMapLocations = $canViewGps && $latestLocations !== [];
if ($hasMapLocations) {
    $this->registerCssFile('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
    $this->registerJsFile('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js');

    $dashboardMarkers = [];
    foreach ($latestLocations as $driverId => $row) {
        $dashboardMarkers[] = [
            'name' => $row['driver']->getDisplayName(),
            'latitude' => (float) $row['location']->latitude,
            'longitude' => (float) $row['location']->longitude,
            'recorded' => Yii::$app->formatter->asDatetime($row['location']->recorded_at),
            'trackUrl' => Url::to(['/gps/track', 'driver_id' => (int) $driverId]),
        ];
    }
    $markersJson = Json::htmlEncode($dashboardMarkers);
    $mapJs = <<<JS
(function () {
    var mapElement = document.getElementById('dashboardMap');
    if (!mapElement || typeof L === 'undefined') { return; }

    var markers = {$markersJson};
    var map = L.map(mapElement, {
        scrollWheelZoom: false,
        zoomControl: true,
        attributionControl: true
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    var bounds = [];
    markers.forEach(function (marker) {
        var point = L.circleMarker([marker.latitude, marker.longitude], {
            radius: 6,
            color: '#315CF5',
            weight: 2,
            fillColor: '#315CF5',
            fillOpacity: 0.22
        }).addTo(map);
        point.bindPopup(
            '<strong>' + escapeHtml(marker.name) + '</strong><br>' +
            escapeHtml(marker.recorded) + '<br>' +
            '<a href="' + escapeHtml(marker.trackUrl) + '">View history</a>'
        );
        bounds.push([marker.latitude, marker.longitude]);
    });

    if (bounds.length === 1) {
        map.setView(bounds[0], 13);
    } else if (bounds.length > 1) {
        map.fitBounds(bounds, { padding: [24, 24], maxZoom: 14 });
    }
})();
JS;
    $this->registerJs($mapJs);
}

$initial = static function (?string $name): string {
    $name = trim((string) $name);
    return $name !== '' ? mb_strtoupper(mb_substr($name, 0, 1)) : '?';
};

$deliveryTone = static function (string $status): string {
    return match ($status) {
        DeliveryStatus::PENDING => 'warning',
        DeliveryStatus::ASSIGNED, DeliveryStatus::PICKED_UP, DeliveryStatus::IN_TRANSIT => 'info',
        DeliveryStatus::DELIVERED => 'success',
        DeliveryStatus::FAILED => 'danger',
        default => 'neutral',
    };
};

$deliveryActivityIcon = static function (string $status): string {
    return match ($status) {
        DeliveryStatus::PENDING => 'bi-hourglass',
        DeliveryStatus::ASSIGNED => 'bi-person-check',
        DeliveryStatus::PICKED_UP => 'bi-box-seam',
        DeliveryStatus::IN_TRANSIT => 'bi-truck',
        DeliveryStatus::DELIVERED => 'bi-check2-circle',
        DeliveryStatus::FAILED => 'bi-exclamation-triangle',
        DeliveryStatus::RETURNED => 'bi-arrow-counterclockwise',
        default => 'bi-circle',
    };
};

$notificationIcon = static function (string $type): string {
    return match ($type) {
        NotificationType::ASSIGNMENT => 'bi-person-check',
        NotificationType::STATUS => 'bi-arrow-repeat',
        NotificationType::PAYMENT => 'bi-credit-card',
        default => 'bi-info-circle',
    };
};
?>
<div class="dms-kpi-grid">
    <?php foreach ($cards as $card): ?>
        <?php $isAllowed = Yii::$app->user->can($card['permission']); ?>
        <?php if ($isAllowed): ?>
            <a class="dms-kpi-card" href="<?= Url::to($card['url']) ?>">
        <?php else: ?>
            <div class="dms-kpi-card">
        <?php endif; ?>
                <span class="dms-kpi-main">
                    <span class="dms-kpi-label"><?= Html::encode($card['label']) ?></span>
                    <span class="dms-kpi-value"><?= Html::encode($card['value']) ?></span>
                </span>
                <span class="dms-kpi-icon tone-<?= Html::encode($card['tone']) ?>">
                    <i class="bi <?= Html::encode($card['icon']) ?>" aria-hidden="true"></i>
                </span>
        <?php if ($isAllowed): ?>
            </a>
        <?php else: ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<div class="dms-dashboard">
    <div class="dms-dashboard-left">
        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Recent orders</h2>
                <?php if ($canViewOrders): ?>
                    <a class="dms-panel-link" href="<?= Url::to(['/order/index']) ?>">View all <i class="bi bi-arrow-right-short" aria-hidden="true"></i></a>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table dms-table dms-orders-table align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Order number</th>
                        <th>Time</th>
                        <th>Customer</th>
                        <th>Status</th>
                        <th class="text-end">Total</th>
                        <th class="text-end"></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($recentOrders === []): ?>
                        <tr>
                            <td colspan="6">
                                <div class="dms-empty">
                                    <i class="bi bi-inbox" aria-hidden="true"></i>
                                    <span>No orders have been recorded yet.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($recentOrders as $order): ?>
                        <?php $customerName = $order->customer?->customer_name; ?>
                        <tr>
                            <td class="text-nowrap">
                                <?php if ($canViewOrders): ?>
                                    <a class="dms-order-link" href="<?= Url::to(['/order/view', 'id' => $order->id]) ?>">
                                        <?= Html::encode($order->order_number) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="dms-order-link"><?= Html::encode($order->order_number) ?></span>
                                <?php endif; ?>
                                <div class="dms-meta dms-order-meta">
                                    <?= Html::encode(Yii::$app->formatter->asDatetime($order->created_at, 'php:M j, H:i')) ?>
                                    <span class="dms-meta-separator" aria-hidden="true">·</span>
                                    <?= Html::encode($customerName ?? '—') ?>
                                </div>
                            </td>
                            <td class="text-nowrap">
                                <span class="dms-muted-text"><?= Html::encode(Yii::$app->formatter->asDatetime($order->created_at, 'php:M j, H:i')) ?></span>
                            </td>
                            <td>
                                <div class="dms-person">
                                    <span class="dms-person-avatar"><?= Html::encode($initial($customerName)) ?></span>
                                    <span class="dms-person-name"><?= Html::encode($customerName ?? '—') ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge text-bg-<?= Html::encode($order->getStatusBadge()) ?>"><?= Html::encode($order->getStatusLabel()) ?></span>
                            </td>
                            <td class="text-end text-nowrap fw-semibold">$<?= number_format((float) $order->total_amount, 2) ?></td>
                            <td class="text-end">
                                <?php if ($canViewOrders): ?>
                                    <a class="dms-table-action" href="<?= Url::to(['/order/view', 'id' => $order->id]) ?>">View</a>
                                <?php else: ?>
                                    <span class="dms-muted-text">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Active deliveries</h2>
                <?php if ($canViewDeliveries): ?>
                    <a class="dms-panel-link" href="<?= Url::to(['/delivery/index']) ?>">View all <i class="bi bi-arrow-right-short" aria-hidden="true"></i></a>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table dms-table dms-deliveries-table align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Delivery number</th>
                        <th>Driver</th>
                        <th>Status</th>
                        <th class="text-end"></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($activeDeliveries === []): ?>
                        <tr>
                            <td colspan="4">
                                <div class="dms-empty">
                                    <i class="bi bi-truck" aria-hidden="true"></i>
                                    <span>No deliveries are currently in progress.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($activeDeliveries as $delivery): ?>
                        <?php $assignment = $delivery->activeAssignment; ?>
                        <?php $driverName = $assignment?->driver?->getDisplayName(); ?>
                        <tr>
                            <td class="text-nowrap">
                                <?php if ($canViewDeliveries): ?>
                                    <a class="dms-order-link" href="<?= Url::to(['/delivery/view', 'id' => $delivery->id]) ?>">
                                        <?= Html::encode($delivery->delivery_number) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="dms-order-link"><?= Html::encode($delivery->delivery_number) ?></span>
                                <?php endif; ?>
                                <div class="dms-meta"><?= Html::encode($delivery->order?->order_number ?? '—') ?></div>
                                <div class="dms-meta dms-driver-meta"><?= Html::encode($driverName ?? 'Unassigned') ?></div>
                            </td>
                            <td>
                                <div class="dms-person">
                                    <span class="dms-person-avatar"><?= Html::encode($initial($driverName)) ?></span>
                                    <span class="dms-person-name"><?= Html::encode($driverName ?? 'Unassigned') ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge text-bg-<?= Html::encode($delivery->getStatusBadge()) ?>"><?= Html::encode($delivery->getStatusLabel()) ?></span>
                            </td>
                            <td class="text-end">
                                <?php if ($canViewDeliveries): ?>
                                    <a class="dms-table-action" href="<?= Url::to(['/delivery/view', 'id' => $delivery->id]) ?>">View</a>
                                <?php else: ?>
                                    <span class="dms-muted-text">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Latest deliveries</h2>
                <?php if ($canViewDeliveries): ?>
                    <a class="dms-panel-link" href="<?= Url::to(['/delivery/index']) ?>">View all <i class="bi bi-arrow-right-short" aria-hidden="true"></i></a>
                <?php endif; ?>
            </div>
            <?php if ($latestDeliveries === []): ?>
                <div class="dms-empty">
                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                    <span>No recent delivery activity.</span>
                </div>
            <?php else: ?>
                <div class="dms-activity-list">
                    <?php foreach ($latestDeliveries as $delivery): ?>
                        <?php
                        $tone = $deliveryTone($delivery->status);
                        $icon = $deliveryActivityIcon($delivery->status);
                        $updatedAt = Yii::$app->formatter->asDatetime($delivery->updated_at);
                        ?>
                        <div class="dms-activity-item">
                            <span class="dms-activity-icon tone-<?= Html::encode($tone) ?>">
                                <i class="bi <?= Html::encode($icon) ?>" aria-hidden="true"></i>
                            </span>
                            <div class="dms-activity-content">
                                <div class="dms-activity-top">
                                    <?php if ($canViewDeliveries): ?>
                                        <a class="dms-activity-title" href="<?= Url::to(['/delivery/view', 'id' => $delivery->id]) ?>">
                                            <?= Html::encode($delivery->delivery_number) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="dms-activity-title"><?= Html::encode($delivery->delivery_number) ?></span>
                                    <?php endif; ?>
                                    <span class="badge text-bg-<?= Html::encode($delivery->getStatusBadge()) ?>"><?= Html::encode($delivery->getStatusLabel()) ?></span>
                                </div>
                                <div class="dms-activity-meta">
                                    <?= Html::encode($delivery->order?->order_number ?? '—') ?>
                                    <?php if ($delivery->order?->customer?->customer_name): ?>
                                        <span class="dms-meta-separator" aria-hidden="true">·</span>
                                        <?= Html::encode($delivery->order->customer->customer_name) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="dms-activity-time" title="<?= Html::encode($updatedAt) ?>">
                                    Updated <?= Html::encode(Yii::$app->formatter->asRelativeTime($delivery->updated_at)) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <aside class="dms-dashboard-right">
        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Delivery analytics</h2>
                <?php if ($canViewReports): ?>
                    <a class="dms-panel-link" href="<?= Url::to(['/report/index']) ?>">Reports <i class="bi bi-arrow-right-short" aria-hidden="true"></i></a>
                <?php endif; ?>
            </div>
            <div class="dms-analytics-body">
                <div class="dms-analytics-top">
                    <div>
                        <div class="dms-analytics-label">Revenue collected today</div>
                        <div class="dms-analytics-value">$<?= number_format((float) $stats['revenueToday'], 2) ?></div>
                        <div class="dms-analytics-note">Paid payments recorded today</div>
                    </div>
                    <span class="dms-analytics-icon">
                        <i class="bi bi-graph-up-arrow" aria-hidden="true"></i>
                    </span>
                </div>

                <div class="dms-mini-stats">
                    <div class="dms-mini-stat">
                        <span>Orders</span>
                        <strong><?= number_format($totalOrders) ?></strong>
                    </div>
                    <div class="dms-mini-stat">
                        <span>Deliveries</span>
                        <strong><?= number_format($totalDeliveries) ?></strong>
                    </div>
                </div>

                <div class="dms-chart-head">
                    <span>Delivery status</span>
                    <span>All time</span>
                </div>
                <div class="dms-donut-row">
                    <div class="dms-donut<?= $totalDeliveries === 0 ? ' is-empty' : '' ?>"
                         style="<?= Html::encode($donutStyle) ?>"
                         role="img"
                         aria-label="Delivery status distribution">
                        <div class="dms-donut-hole">
                            <strong><?= number_format($totalDeliveries) ?></strong>
                            <span>deliveries</span>
                        </div>
                    </div>
                    <div class="dms-legend">
                        <div class="dms-legend-item">
                            <span class="dms-legend-dot" style="background:#F5A623;"></span>
                            Awaiting
                            <span class="dms-legend-count"><?= number_format($pendingDeliveries) ?></span>
                        </div>
                        <div class="dms-legend-item">
                            <span class="dms-legend-dot" style="background:#315CF5;"></span>
                            In progress
                            <span class="dms-legend-count"><?= number_format($inProgressDeliveries) ?></span>
                        </div>
                        <div class="dms-legend-item">
                            <span class="dms-legend-dot" style="background:#16A36A;"></span>
                            Delivered
                            <span class="dms-legend-count"><?= number_format($deliveredDeliveries) ?></span>
                        </div>
                        <div class="dms-legend-item">
                            <span class="dms-legend-dot" style="background:#E5484D;"></span>
                            Exceptions
                            <span class="dms-legend-count"><?= number_format($exceptionDeliveries) ?></span>
                        </div>
                    </div>
                </div>

                <div class="dms-payment-block">
                    <div class="dms-section-row">
                        <span class="dms-section-label">Collections</span>
                        <?php if ($canViewPayments): ?>
                            <a class="dms-inline-link" href="<?= Url::to(['/payment/index']) ?>">Payments</a>
                        <?php endif; ?>
                    </div>
                    <div class="dms-payment-row">
                        <span>Paid</span>
                        <strong>$<?= number_format((float) $paidStats['amount'], 2) ?></strong>
                    </div>
                    <div class="dms-progress"
                         role="progressbar"
                         aria-label="Collected payments"
                         aria-valuemin="0"
                         aria-valuemax="100"
                         aria-valuenow="<?= (int) round($paidPercent) ?>">
                        <span class="dms-progress-fill" style="width:<?= number_format($paidPercent, 2, '.', '') ?>%;"></span>
                    </div>
                    <div class="dms-payment-row">
                        <span>Outstanding</span>
                        <strong>$<?= number_format((float) $pendingStats['amount'], 2) ?></strong>
                    </div>
                    <div class="dms-payment-note">
                        <?= number_format((int) $paidStats['count']) ?> paid
                        · <?= number_format((int) $pendingStats['count']) ?> pending
                        <?php if ((float) $refundedStats['amount'] > 0): ?>
                            · $<?= number_format((float) $refundedStats['amount'], 2) ?> refunded
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

     
    </aside>
</div>
