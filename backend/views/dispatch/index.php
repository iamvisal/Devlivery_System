<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var array $queue */
/** @var array $drivers */
/** @var ?common\models\Delivery $selected */
/** @var common\models\Vehicle[] $vehicles */

use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\DeliveryStatusHistory;
use common\models\Driver;
use common\models\OrderAddress;
use common\models\Order;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var array $sel */
$sel = [
    'delivery' => $selected,
    'order' => $selected !== null ? $selected->order : null,
    'addresses' => [],
    'history' => [],
    'activeDriver' => null,
];
if ($selected !== null) {
    $sel['order'] = $selected->order;
    $sel['addresses'] = OrderAddress::find()->where(['order_id' => $selected->order_id])->all();
    $sel['history'] = DeliveryStatusHistory::find()
        ->where(['delivery_id' => $selected->id])
        ->orderBy(['id' => SORT_DESC])
        ->limit(8)
        ->all();
    $sel['activeDriver'] = DeliveryAssignment::find()
        ->where(['delivery_id' => $selected->id, 'status' => DeliveryAssignment::STATUS_ACTIVE])
        ->one();
}

$statusColor = function (int $status): string {
    return match (true) {
        in_array($status, [Delivery::STATUS_PENDING, Delivery::STATUS_CONFIRMED], true) => 'secondary',
        in_array($status, [Delivery::STATUS_READY_FOR_DISPATCH], true) => 'info',
        in_array($status, [Delivery::STATUS_ASSIGNED, Delivery::STATUS_ACCEPTED], true) => 'primary',
        in_array($status, [Delivery::STATUS_GOING_TO_PICKUP, Delivery::STATUS_PICKED_UP, Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED], true) => 'warning',
        $status === Delivery::STATUS_DELIVERED => 'success',
        $status === Delivery::STATUS_FAILED => 'danger',
        $status === Delivery::STATUS_RETURNED => 'dark',
        $status === Delivery::STATUS_CANCELLED => 'light',
        default => 'secondary',
    };
};

// KPI computations from real controller data
$pendingCount = count(array_filter($queue, fn ($r) => $r['status'] === Delivery::STATUS_PENDING));
$activeCount = count(array_filter($queue, fn ($r) => in_array($r['status'], Delivery::ACTIVE_STATUSES, true)));
$onlineDrivers = count(array_filter($drivers, fn ($d) => empty($d['delivery_code'])));
$collectedUsd = 0.0;
foreach ($queue as $row) {
    if (!empty($row['status']) && ($row['status'] === Delivery::STATUS_DELIVERED || $row['status'] === Delivery::STATUS_CONFIRMED)) {
        $collectedUsd += (float) ($row['fee'] ?? 0);
    }
}

$this->title = Yii::t('app', 'Dispatch Center');
?>
<h1 class="h5 fw-bold mb-0" id="adminPageTitle" style="margin-top: 0.25rem;">
    <?= Yii::t('app', 'Dispatch Center') ?>
</h1>
<div class="small text-muted" id="adminPageSubtitle">
    <?= Html::encode(Yii::$app->params['company']['name'] ?? 'Satya Delivery') ?> &middot; <?= Yii::t('app', 'Live Yii2 MVC Queue') ?>
</div>

<?php if (Yii::$app->session->hasFlash('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
        <?= Html::encode(Yii::$app->session->getFlash('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (Yii::$app->session->hasFlash('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
        <?= Html::encode(Yii::$app->session->getFlash('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Top Operational Metric Strip (prototype design tokens) -->
<div class="kd-metric-strip mb-4">
    <div class="kd-metric-cell">
        <div class="kd-metric-label" data-i18n="kpi_unassigned"><?= Yii::t('app', 'Unassigned queue') ?></div>
        <div class="kd-metric-value font-mono-tabular text-warning" id="kpiUnassigned"><?= (int) $pendingCount ?></div>
        <div class="kd-metric-sub"><?= Yii::t('app', 'Awaiting driver dispatch') ?></div>    </div>
    <div class="kd-metric-cell">
        <div class="kd-metric-label" data-i18n="kpi_transit"><?= Yii::t('app', 'Active in-transit') ?></div>
        <div class="kd-metric-value font-mono-tabular text-primary" id="kpiActive"><?= (int) $activeCount ?></div>
        <div class="kd-metric-sub"><?= Yii::t('app', 'Assigned, picked up, or en route') ?></div>
    </div>
    <div class="kd-metric-cell">
        <div class="kd-metric-label" data-i18n="kpi_drivers"><?= Yii::t('app', 'Online drivers') ?></div>
        <div class="kd-metric-value font-mono-tabular" style="color: var(--kd-emerald);" id="kpiDrivers">
            <?= (int) $onlineDrivers ?> / <?= count($drivers) ?>
        </div>
        <div class="kd-metric-sub"><?= Yii::t('app', 'Phnom Penh active fleet') ?></div>
    </div>
    <div class="kd-metric-cell">
        <div class="kd-metric-label" data-i18n="kpi_collected"><?= Yii::t("app", "Today's COD + KHQR collected") ?></div>
        <div class="kd-metric-value font-mono-tabular" id="kpiCollected">
            <?= kampuFormatMoneyAdmin($collectedUsd) ?>
        </div>
        <div class="kd-metric-sub" id="kpiCollectedSub">Rate: 4,100 KHR / USD</div>
    </div>
</div>

<div class="row g-3">
    <!-- Left/Center (8 cols): Delivery Queue Table -->
    <div class="col-xl-8">
        <div class="kd-panel">
            <div class="kd-panel-header flex-wrap">
                <div class="d-flex flex-wrap align-items-center gap-1" id="statusFilterBar">
                    <button class="kd-filter-pill active" data-filter="all" data-i18n="filter_all"><?= Yii::t('app', 'All') ?></button>
                    <button class="kd-filter-pill" data-filter="pending" data-i18n="status_pending"><?= Yii::t('app', 'Pending') ?></button>
                    <button class="kd-filter-pill" data-filter="assigned" data-i18n="status_assigned"><?= Yii::t('app', 'Assigned') ?></button>
                    <button class="kd-filter-pill" data-filter="in_transit" data-i18n="status_in_transit"><?= Yii::t('app', 'In transit') ?></div>
                    <button class="kd-filter-pill" data-filter="delivered" data-i18n="status_delivered"><?= Yii::t('app', 'Delivered') ?></button>
                    <button class="kd-filter-pill" data-filter="failed" data-i18n="status_failed"><?= Yii::t('app', 'Failed') ?></button>
                </div>
                <div class="input-group input-group-sm" style="max-width: 240px;">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="adminSearchInput" class="form-control border-start-0"
                           placeholder="<?= Yii::t('app', 'Search waybill or customer') ?>"
                           oninput="kampuAdminRenderDispatch()" />
                </div>
            </div>

            <div class="table-responsive">
                <table class="table kd-table align-middle" id="dispatchTable">
                    <thead>
                        <tr>
                            <th data-i18n="col_waybill"><?= Yii::t('app', 'Waybill') ?></th>
                            <th data-i18n="col_route"><?= Yii::t('app', 'Pickup → Dropoff') ?></th>
                            <th data-i18n="col_fee"><?= Yii::t('app', 'Fee & Payment') ?></th>
                            <th data-i18n="col_driver"><?= Yii::t('app', 'Driver') ?></th>
                            <th data-i18n="col_status"><?= Yii::t('app', 'Status') ?></th>
                            <th class="text-end" data-i18n="col_actions"><?= Yii::t('app', 'Actions') ?></th>
                        </tr>
                    </thead>
                    <tbody id="dispatchTableBody">
                        <?php
                        $driverById = [];
                        foreach ($drivers as $d) {
                            $driverById[$d['driver_id']] = $d;
                        }
                        $inTransitStatuses = [Delivery::STATUS_ACCEPTED, Delivery::STATUS_GOING_TO_PICKUP, Delivery::STATUS_PICKED_UP, Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED];
                        foreach ($queue as $row):
                            $o = $row['order'] ?? [];
                            $driverId = $o['driver_id'] ?? null;
                            $driver = $driverId !== null ? ($driverById[$driverId] ?? null) : null;
                            $status = (int) $row['status'];
                            $inTransit = in_array($status, $inTransitStatuses, true);
                        ?>
                        <tr>
                            <td>
                                <div class="font-mono-tabular fw-semibold text-dark"><?= Html::encode($row['delivery_code'] ?? '') ?></div>
                                <div class="small text-muted"><?= Html::encode($o['customer_name'] ?? '—') ?></div>
                            </td>
                            <td>
                                <div class="small fw-medium"><?= Html::encode($o['order_number'] ?? '—') ?></div>
                                <div class="small text-muted"><i class="bi bi-arrow-return-right me-1"></i><?= Html::encode($o['customer_name'] ?? '—') ?></div>
                            </td>
                            <td>
                                <div class="font-mono-tabular fw-semibold">
                                    <?= kampuFormatMoneyAdmin((float) ($row['fee'] ?? 0)) ?>
                                </div>
                                <div class="mt-1">
                                    <span class="kd-pay-badge">COD</span>
                                </div>
                            </td>
                            <td>
                                <?php if ($driver): ?>
                                    <div class="small fw-medium"><?= Html::encode($driver['full_name'] ?? $driver['driver_code'] ?? '—') ?></div>
                                    <div class="font-mono-tabular text-muted" style="font-size: 0.74rem;">
                                        <?= Html::encode($driver['license_number'] ?? '') ?>
                                    </div>
                                <?php else: ?>
                                    <span class="small text-muted fst-italic"><?= Yii::t('app', 'Unassigned') ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="kd-badge
                                    <?= match (true) {
                                        $status === Delivery::STATUS_PENDING => 'kd-badge-pending',
                                        $status === Delivery::STATUS_ASSIGNED => 'kd-badge-assigned',
                                        $inTransit => 'kd-badge-transit',
                                        $status === Delivery::STATUS_DELIVERED => 'kd-badge-delivered',
                                        $status === Delivery::STATUS_FAILED => 'kd-badge-failed',
                                        default => 'kd-badge-pending',
                                    } ?>">
                                    <?= Html::encode(Delivery::STATUS_MAP[$status] ?? Yii::t('app', 'Unknown')) ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if ($status === Delivery::STATUS_PENDING || $status === Delivery::STATUS_FAILED): ?>
                                    <button class="btn btn-sm btn-primary me-1"
                                            onclick="kampuAdminOpenAssignModal(<?= (int) $row['id'] ?>)">
                                        <?= Yii::t('app', 'Assign driver') ?>
                                    </button>
                                <?php endif; ?>
                                <a class="btn btn-sm btn-default-waybill"
                                   href="<?= Url::toRoute(['index', 'id' => $row['id']]) ?>">
                                    <?= Yii::t('app', 'Details') ?>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if ($queue === []): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    <?= Yii::t('app', 'No active deliveries. Confirm an order to create one.') ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right (4 cols): Live Fleet Availability + Phnom Penh Mini-Map -->
    <div class="col-xl-4">
        <div class="kd-panel mb-3">
            <div class="kd-panel-header">
                <span class="fw-semibold" data-i18n="panel_fleet"><?= Yii::t('app', 'Live fleet availability') ?></span>
                <span class="small text-muted font-mono-tabular" id="fleetSummaryLabel">
                    <?= count($drivers) ?> vehicles
                </span>
            </div>
            <div class="list-group list-group-flush" id="fleetListContainer">
                <?php foreach ($drivers as $d): ?>
                    <div class="list-group-item d-flex align-items-center justify-content-between py-2 px-3">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="kd-dot
                                    <?= match ((int) ($d['availability'] ?? 0)) {
                                        Driver::AVAILABILITY_AVAILABLE => 'kd-dot-online',
                                        Driver::AVAILABILITY_ON_DELIVERY => 'kd-dot-busy',
                                        default => 'kd-dot-offline',
                                    } ?>"></span>
                                <span class="fw-semibold small"><?= Html::encode($d['full_name'] ?? $d['driver_code'] ?? '—') ?></span>
                                <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">
                                    <?= Html::encode($d['license_number'] ?? '') ?>
                                </span>
                            </div>
                            <div class="small text-muted font-mono-tabular" style="font-size: 0.74rem;">
                                <?= Html::encode($d['license_number'] ?? '') ?> · <?= Html::encode($d['delivery_code'] ?? '—') ?>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge
                                <?= !empty($d['delivery_code']) ? 'bg-primary-subtle text-primary' : 'bg-light text-muted' ?>
                                font-mono-tabular">
                                <?= !empty($d['delivery_code']) ? '1 job' : '0 jobs' ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Stylized Phnom Penh District Dispatch Mini-Map (SVG) -->
            <div class="kd-map-wrap p-2">
                <div class="d-flex justify-content-between align-items-center px-1 mb-1">
                    <span class="small fw-semibold text-dark"><i class="bi bi-map me-1 text-primary"></i><?= Yii::t('app', 'Phnom Penh Dispatch Map') ?></span>
                    <span class="small text-muted" style="font-size: 0.72rem;">Click pins to inspect</span>
                </div>
                <svg viewBox="0 0 360 220" class="w-100 rounded border bg-white" style="height: 210px;" id="ppMiniMap">
                    <path d="M 215 0 Q 225 65 245 105 Q 258 140 272 220" fill="none" stroke="#CBE3F5" stroke-width="24" />
                    <path d="M 245 105 Q 290 75 360 40" fill="none" stroke="#CBE3F5" stroke-width="18" />
                    <line x1="30" y1="88" x2="232" y2="88" stroke="#E2E8F0" stroke-width="3" />
                    <line x1="185" y1="10" x2="185" y2="210" stroke="#E2E8F0" stroke-width="3" />
                    <line x1="90" y1="145" x2="240" y2="145" stroke="#E2E8F0" stroke-width="2.5" />
                    <line x1="130" y1="25" x2="130" y2="195" stroke="#E2E8F0" stroke-width="2" />

                    <text x="52" y="42" fill="#64748B" font-size="9" font-weight="600">Sen Sok</text>
                    <text x="115" y="68" fill="#64748B" font-size="9" font-weight="600">Toul Kork</text>
                    <text x="192" y="78" fill="#64748B" font-size="9" font-weight="600">Daun Penh</text>
                    <text x="192" y="132" fill="#64748B" font-size="9" font-weight="600">BKK1</text>
                    <text x="148" y="182" fill="#64748B" font-size="9" font-weight="600">Mean Chey</text>
                    <text x="275" y="55" fill="#64748B" font-size="9" font-weight="600">Chroy Changvar</text>

                    <g id="mapPinsLayer"></g>
                </svg>
                <div class="d-flex justify-content-between align-items-center mt-1 px-1" style="font-size: 0.72rem;">
                    <span><span class="kd-dot kd-dot-online me-1"></span><?= Yii::t('app', 'Driver online') ?></span>
                    <span><span class="kd-dot kd-dot-busy me-1"></span><?= Yii::t('app', 'Driver busy') ?></span>
                    <span><span class="kd-dot" style="background: var(--kd-crimson); margin-right: 4px;"></span><?= Yii::t('app', 'Pending pickup') ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reconciliation module placeholder (hidden by default) -->
<div id="adminView-reconciliation" class="d-none mt-4">
    <div class="kd-panel">
        <div class="kd-panel-header">
            <div>
                <span class="fw-semibold" data-i18n="nav_reconcile"><?= Yii::t('app', 'Cash & KHQR Reconciliation') ?></span>
                <span class="small text-muted ms-2">ABA PayWay / Bakong KHQR (USD 840) & Driver COD Settlement</span>
            </div>
        </div>
        <div class="table-responsive mt-3">
            <table class="table kd-table align-middle">
                <thead>
                    <tr>
                        <th><?= Yii::t('app', 'Waybill') ?></th>
                        <th><?= Yii::t('app', 'Payment Method') ?></th>
                        <th>PayWay / KHQR Ref</th>
                        <th><?= Yii::t('app', 'Fee & Payment') ?></th>
                        <th><?= Yii::t('app', 'Driver') ?></th>
                        <th><?= Yii::t('app', 'Status') ?></th>
                        <th class="text-end"><?= Yii::t('app', 'Actions') ?></th>
                    </tr>
                </thead>
                <tbody id="reconciliationTableBody"></tbody>
            </table>
        </div>
    </div>
</div>

<?php
// Helper: format money for admin (mirrors kampuAdminFormatMoney in JS)
function kampuFormatMoneyAdmin(float $usd): string
{
    $khrRate = 4100;
    return '$' . number_format($usd, 2);
}
?>

<!-- Assign Driver Modal (prototype) wired to real controller endpoint -->
<div class="modal fade" id="assignDriverModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <div>
                    <h5 class="modal-title h6 fw-bold mb-0"><?= Yii::t('app', 'Assign driver to waybill') ?></h5>
                    <div class="small font-mono-tabular text-primary" id="assignModalTrk">TRK-8842K</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="p-2 rounded border mb-3 small" style="background: var(--kd-canvas);" id="assignModalRoute"></div>
                <label class="form-label small fw-semibold"><?= Yii::t('app', 'Select available driver') ?></label>
                <div class="list-group" id="assignDriverList"></div>
            </div>
            <div class="modal-footer border-top">
                <?php ActiveForm::begin([
                    'id' => 'assign-driver-form',
                    'action' => Url::toRoute(['assign']),
                    'method' => 'post',
                    'options' => ['class' => 'd-none'],
                ]); ?>
                <input type="hidden" name="dispatch[delivery_id]" id="assignDeliveryId">
                <input type="hidden" name="dispatch[driver_id]" id="assignDriverId">
                <?php ActiveForm::end(); ?>
                <button type="button" class="btn btn-sm btn-default-waybill" data-bs-dismiss="modal"><?= Yii::t('app', 'Cancel') ?></button>
                <button type="button" class="btn btn-sm btn-primary" onclick="kampuAdminConfirmAssignment()"><?= Yii::t('app', 'Confirm assignment') ?></button>
            </div>
        </div>
    </div>
</div>

<script>
/* Admin dispatch page JS — bridges prototype UI to real Yii2 endpoints. */
(function () {
    const KHR_RATE = 4100;
    const driversRaw = <?= json_encode(array_values($drivers ?? [])) ?>;
    const ordersRaw = <?= json_encode(array_values($queue ?? [])) ?>;

    // Build driver lookup
    const driverById = {};
    driversRaw.forEach(d => { driverById[d.driver_id] = d; });

    const pendingStatuses = [10, 20, 30, 40, 50, 60, 70, 80, 90];
    const inTransitStatuses = [50, 60, 70, 80, 90];

    function formatMoney(usd) {
        return kampuAdmin.formatMoney(usd || 0);
    }

    function getStatusBadgeHtml(status) {
        const map = {
            10:  { cls: 'kd-badge-pending',   label: '<?= Yii::t('app', 'Pending') ?>' },
            20:  { cls: 'kd-badge-pending',   label: '<?= Yii::t('app', 'Confirmed') ?>' },
            30:  { cls: 'kd-badge-pending',   label: '<?= Yii::t('app', 'Ready for dispatch') ?>' },
            40:  { cls: 'kd-badge-assigned',  label: '<?= Yii::t('app', 'Assigned') ?>' },
            50:  { cls: 'kd-badge-assigned',  label: '<?= Yii::t('app', 'Accepted') ?>' },
            60:  { cls: 'kd-badge-transit',   label: '<?= Yii::t('app', 'Going to pickup') ?>' },
            70:  { cls: 'kd-badge-transit',   label: '<?= Yii::t('app', 'Picked up') ?>' },
            80:  { cls: 'kd-badge-transit',   label: '<?= Yii::t('app', 'In transit') ?>' },
            90:  { cls: 'kd-badge-transit',   label: '<?= Yii::t('app', 'Arrived') ?>' },
            100: { cls: 'kd-badge-delivered', label: '<?= Yii::t('app', 'Delivered') ?>' },
            110: { cls: 'kd-badge-failed',    label: '<?= Yii::t('app', 'Failed') ?>' },
        };
        const item = map[status] || { cls: 'kd-badge-pending', label: status };
        return `<span class="kd-badge ${item.cls}">${item.label}</span>`;
    }

    function getDriverById(id) {
        return driverById[id] || null;
    }

    function renderAdminKPIs() {
        const pending = ordersRaw.filter(o => o.status === 10).length;
        const active = ordersRaw.filter(o => inTransitStatuses.includes(o.status) || o.status === 40 || o.status === 50).length;
        const onlineDrivers = driversRaw.filter(d => !d.delivery_code).length;
        const collectedUsd = ordersRaw.reduce((sum, o) => {
            if (o.status === 100 || o.status === 20) return sum + (o.fee || 0);
            return sum;
        }, 0);

        const kpiUnassigned = document.getElementById('kpiUnassigned');
        const kpiActive = document.getElementById('kpiActive');
        const kpiDrivers = document.getElementById('kpiDrivers');
        const kpiCollected = document.getElementById('kpiCollected');
        const sidebarBadge = document.getElementById('sidebarPendingBadge');
        if (kpiUnassigned) kpiUnassigned.textContent = pending;
        if (kpiActive) kpiActive.textContent = active;
        if (kpiDrivers) kpiDrivers.textContent = onlineDrivers + ' / ' + driversRaw.length;
        if (kpiCollected) kpiCollected.textContent = formatMoney(collectedUsd);
        if (sidebarBadge) sidebarBadge.textContent = pending;
    }

    function renderAdminDispatch() {
        renderAdminKPIs();
        const input = document.getElementById('adminSearchInput');
        const query = (input ? input.value : '').trim().toLowerCase();

        // Filter pills
        const activePill = document.querySelector('#statusFilterBar .kd-filter-pill.active');
        const filter = activePill ? activePill.dataset.filter : 'all';

        const filtered = ordersRaw.filter(o => {
            const matchesQuery = !query ||
                (o.delivery_code || '').toLowerCase().includes(query) ||
                (o.customer_name || '').toLowerCase().includes(query);
            if (!matchesQuery) return false;
            if (filter === 'all') return true;
            if (filter === 'pending') return o.status === 10;
            if (filter === 'assigned') return o.status === 40;
            if (filter === 'in_transit') return inTransitStatuses.includes(o.status);
            if (filter === 'delivered') return o.status === 100;
            if (filter === 'failed') return o.status === 110;
            return true;
        });

        const tbody = document.getElementById('dispatchTableBody');
        if (!filtered.length) {
            tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted"><?= Yii::t('app', 'No matching waybills found.') ?></td></tr>`;
        } else {
            tbody.innerHTML = filtered.map(o => {
                const driver = getDriverById(o.driver_id);
                let paymentBadge = '<span class="kd-pay-badge">COD</span>';
                if (o.payment_method === 'bakong_khqr') {
                    paymentBadge = '<span class="kd-pay-badge kd-pay-khqr">Bakong KHQR</span>';
                } else if (o.payment_method === 'aba_payway_modal' || o.payment_method === 'aba_payway_link') {
                    paymentBadge = '<span class="kd-pay-badge kd-pay-aba">ABA PayWay</span>';
                }
                return `
                    <tr>
                        <td>
                            <div class="font-mono-tabular fw-semibold text-dark">${o.delivery_code}</div>
                            <div class="small text-muted">${o.customer_name || '—'}</div>
                        </td>
                        <td>
                            <div class="small fw-medium">${o.pickup_address || '—'}</div>
                            <div class="small text-muted"><i class="bi bi-arrow-return-right me-1"></i>${o.dropoff_address || '—'}</div>
                        </td>
                        <td>
                            <div class="font-mono-tabular fw-semibold">${formatMoney(o.fee)}</div>
                            <div class="mt-1">${paymentBadge}</div>
                        </td>
                        <td>
                            ${driver
                                ? `<div class="small fw-medium">${driver.full_name || driver.driver_code}</div><div class="font-mono-tabular text-muted" style="font-size:0.74rem;">${driver.license_number || ''}</div>`
                                : `<span class="small text-muted fst-italic"><?= Yii::t('app', 'Unassigned') ?></span>`}
                        </td>
                        <td>${getStatusBadgeHtml(o.status)}</td>
                        <td class="text-end text-nowrap">
                            ${(o.status === 10 || o.status === 110)
                                ? `<button class="btn btn-sm btn-primary me-1" onclick="kampuAdminOpenAssignModal(${o.id})"><?= Yii::t('app', 'Assign driver') ?></button>`
                                : ''}
                            <a class="btn btn-sm btn-default-waybill" href="<?= Url::toRoute(['index']) ?>?id=${o.id}"><?= Yii::t('app', 'Details') ?></a>
                        </td>
                    </tr>`;
            }).join('');
        }

        // Fleet panel
        const fleetEl = document.getElementById('fleetListContainer');
        if (fleetEl) {
            fleetEl.innerHTML = driversRaw.map(d => `
                <div class="list-group-item d-flex align-items-center justify-content-between py-2 px-3">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="kd-dot ${d.delivery_code ? 'kd-dot-busy' : 'kd-dot-online'}"></span>
                            <span class="fw-semibold small">${d.full_name || d.driver_code}</span>
                            <span class="badge bg-light text-dark border" style="font-size:0.7rem;">${d.license_number || ''}</span>
                        </div>
                        <div class="small text-muted font-mono-tabular" style="font-size:0.74rem;">${d.license_number || ''} · ${d.delivery_code || '—'}</div>
                    </div>
                    <div class="text-end">
                        <span class="badge ${d.delivery_code ? 'bg-primary-subtle text-primary' : 'bg-light text-muted'} font-mono-tabular">
                            ${d.delivery_code ? '1 job' : '0 jobs'}
                        </span>
                    </div>
                </div>`).join('');
        }

        // Mini-map pins
        const pinsLayer = document.getElementById('mapPinsLayer');
        if (pinsLayer) {
            let pinsSvg = '';
            driversRaw.forEach(d => {
                if (d.delivery_code) return; // busy drivers shown as dots in fleet list
                const color = '#0E8A5F';
                pinsSvg += `<g class="kd-map-pin"><circle cx="${d.x || 180}" cy="${d.y || 110}" r="7" fill="${color}" stroke="#FFFFFF" stroke-width="2" /><title>${d.full_name || d.driver_code}</title></g>`;
            });
            ordersRaw.filter(o => o.status === 10).forEach(o => {
                pinsSvg += `<g class="kd-map-pin" onclick="kampuAdminOpenAssignModal(${o.id})"><rect x="${(o.x || 180) - 6}" y="${(o.y || 110) - 6}" width="12" height="12" rx="3" fill="#C81E3A" stroke="#FFFFFF" stroke-width="2" /><title>Pending: ${o.delivery_code}</title></g>`;
            });
            pinsLayer.innerHTML = pinsSvg;
        }
    }

    // ---- Assign Driver Modal ----
    let selectedOrderForAssign = null;
    let selectedDriverForAssign = null;

    window.kampuAdminOpenAssignModal = function (orderId) {
        const order = ordersRaw.find(o => o.id === orderId);
        if (!order) return;
        selectedOrderForAssign = orderId;

        const onlineDriver = driversRaw.find(d => !d.delivery_code);
        selectedDriverForAssign = onlineDriver ? onlineDriver.driver_id : (driversRaw[0] ? driversRaw[0].driver_id : null);

        document.getElementById('assignModalTrk').textContent = order.delivery_code;
        document.getElementById('assignModalRoute').innerHTML = `
            <div><strong><?= Yii::t('app', 'Pickup') ?>:</strong> ${order.pickup_address || '—'}</div>
            <div><strong><?= Yii::t('app', 'Dropoff') ?>:</strong> ${order.dropoff_address || '—'}</div>`;

        const list = document.getElementById('assignDriverList');
        list.innerHTML = driversRaw.filter(d => !d.delivery_code).map(d => `
            <label class="list-group-item d-flex align-items-center justify-content-between" style="cursor:pointer;">
                <div class="d-flex align-items-center gap-2">
                    <input class="form-check-input me-1" type="radio" name="assignDriverRadio" value="${d.driver_id}"
                        ${d.driver_id === selectedDriverForAssign ? 'checked' : ''}
                        onchange="selectedDriverForAssign = ${d.driver_id}">
                    <div>
                        <div class="fw-semibold small">${d.full_name || d.driver_code} <span class="text-muted fw-normal">(${d.license_number || ''})</span></div>
                        <div class="font-mono-tabular text-muted" style="font-size:0.74rem;">${d.delivery_code || '—'}</div>
                    </div>
                </div>
                <span class="badge bg-light text-dark border font-mono-tabular">${d.delivery_code ? '1 active' : '0 active'}</span>
            </label>`).join('');

        new bootstrap.Modal(document.getElementById('assignDriverModal')).show();
    };

    window.kampuAdminConfirmAssignment = function () {
        if (!selectedOrderForAssign || !selectedDriverForAssign) return;
        document.getElementById('assignDeliveryId').value = selectedOrderForAssign;
        document.getElementById('assignDriverId').value = selectedDriverForAssign;
        document.getElementById('assign-driver-form').requestSubmit();
    };

    // Expose for the layout-level language/currency toggles
    window.kampuAdminRenderDispatch = renderAdminDispatch;

    // Initial render
    document.addEventListener('DOMContentLoaded', () => {
        renderAdminDispatch();
        // Filter pill click handling
        document.querySelectorAll('#statusFilterBar .kd-filter-pill').forEach(p => {
            p.addEventListener('click', function () {
                document.querySelectorAll('#statusFilterBar .kd-filter-pill').forEach(x => x.classList.remove('active'));
                this.classList.add('active');
                renderAdminDispatch();
            });
        });
    });
})();
</script>
