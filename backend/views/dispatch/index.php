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
use common\widgets\StatusBadgeWidget;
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
// Show the dispatch-specific subtitle in the shared layout header (opt-in,
// so no other admin page shows it). The view no longer renders its own H1:
// the layout renders one per-page H1 from $this->title, and the section
// switcher JS (kampuDeliveryAdmin) rewrites that single #adminPageTitle.
$this->params['showPageSubtitle'] = true;
?>
<div id="adminView-dispatch">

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
        <div class="kd-metric-value font-mono-tabular" style="color: var(--kd-cobalt);" id="kpiActive"><?= (int) $activeCount ?></div>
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
                <!-- Vehicle type filter (moto / tuktuk / van) -->
                <div class="d-flex flex-wrap align-items-center gap-1 small">
                    <span class="text-muted" style="font-size:0.75rem;"><?= Yii::t('app', 'Vehicle type') ?>:</span>
                    <?php foreach ($vehicleTypes as $vt => $vtLabel): ?>
                        <button class="kd-filter-pill btn btn-sm btn-outline-secondary" data-vtype="<?= Html::encode($vt) ?>" data-i18n="vt_<?= Html::encode($vt) ?>">
                            <?= Html::encode($vtLabel) ?>
                        </button>
                    <?php endforeach; ?>
                    <button class="kd-filter-pill btn btn-sm btn-outline-secondary" data-vtype="all"><?= Yii::t('app', 'All') ?></button>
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
                            <th class="text-center" style="width: 30px;"><input type="checkbox" id="bulkSelectAll"></th>
                            <th data-i18n="col_waybill"><?= Yii::t('app', 'Waybill') ?></th>
                            <th data-i18n="col_route"><?= Yii::t('app', 'Pickup Î“Ã¥Ã† Dropoff') ?></th>
                            <th data-i18n="col_items"><?= Yii::t('app', 'Items') ?></th>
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
                        foreach ($queue as $row):
                            $o = $row['order'] ?? [];
                            $driverId = $o['driver_id'] ?? null;
                            $driver = $driverId !== null ? ($driverById[$driverId] ?? null) : null;
                            $status = (int) $row['status'];
                        ?>
                        <tr>
                            <td class="text-center"><input type="checkbox" class="bulkSelect" name="delivery_ids[]" value="<?= (int) $row['id'] ?>"></td>
                            <td>
                                <div class="font-mono-tabular fw-semibold text-dark"><?= Html::encode($row['delivery_code'] ?? '') ?></div>
                                <div class="small text-muted"><?= Html::encode($o['customer_name'] ?? 'Î“Ã‡Ã¶') ?></div>
                            </td>
                            <td>
                                <div class="small fw-medium"><?= Html::encode($o['order_number'] ?? 'Î“Ã‡Ã¶') ?></div>
                                <div class="small text-muted"><i class="bi bi-arrow-return-right me-1"></i><?= Html::encode($o['customer_name'] ?? 'Î“Ã‡Ã¶') ?></div>
                                <?php if (!empty($row['items'])): ?>
                                    <div class="small text-muted mt-1">
                                        <?= Html::encode($row['item_count'] ?? 0) ?> item<?= (int) ($row['item_count'] ?? 0) !== 1 ? 's' : '' ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="font-mono-tabular fw-semibold">
                                    <?= kampuFormatMoneyAdmin((float) ($row['fee'] ?? 0)) ?>
                                </div>
                                <div class="mt-1">
                                    <span class="kd-pay-badge"><?= Html::encode($row['payment_method'] ?? 'COD') ?></span>
                                </div>
                            </td>
                            <td>
                                <?php if ($driver): ?>
                                    <div class="small fw-medium"><?= Html::encode($driver['full_name'] ?? $driver['driver_code'] ?? 'Î“Ã‡Ã¶') ?></div>
                                    <div class="font-mono-tabular text-muted" style="font-size: 0.74rem;">
                                        <?= Html::encode($driver['license_number'] ?? '') ?>
                                    </div>
                                <?php else: ?>
                                    <span class="small text-muted fst-italic"><?= Yii::t('app', 'Unassigned') ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= StatusBadgeWidget::widget(['status' => $status, 'size' => 'sm']) ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if ($status === Delivery::STATUS_READY_FOR_DISPATCH || $status === Delivery::STATUS_FAILED): ?>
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

    <!-- Bulk-assign toolbar: select checked deliveries + driver, assign all at once. -->
    <div class="col-xl-8 mt-3">
        <div class="card border-secondary mb-3">
            <div class="card-header bg-dark text-white">
                <span class="fw-semibold"><?= Yii::t('app', 'Bulk assign driver') ?></span>
            </div>
            <div class="card-body py-2">
                <label class="form-label small mb-2 me-2"><?= Yii::t('app', 'Driver') ?></label>
                <select id="bulkDriverSelect" class="form-select form-select-sm d-inline-block w-auto" style="max-width: 260px;">
                    <option value=""><?= Yii::t('app', 'Choose a driver') ?></option>
                    <?php foreach ($drivers as $d): ?>
                        <option value="<?= (int) $d['driver_id'] ?>">
                            <?= Html::encode($d['driver_code'] ?? '') ?> - <?= Html::encode($d['full_name'] ?? '') ?>
                            (<?= Driver::getVehicleTypeOptions()[$d['vehicle_type'] ?? ''] ?? $d['vehicle_type'] ?? 'Î“Ã‡Ã¶' ?>)
                            <span class="text-muted small">[<?= (int) $d['active_load'] ?? 0 ?> / <?= (int) $d['capacity'] ?? 0 ?>]</span>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" id="bulkAssignBtn" class="btn btn-sm btn-primary ms-2"><?= Yii::t('app', 'Assign selected') ?></button>
                <span class="text-muted small ms-2"><?= Yii::t('app', 'Select checkboxes above, then assign all to one driver') ?></span>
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
                                <span class="fw-semibold small"><?= Html::encode($d['full_name'] ?? $d['driver_code'] ?? 'Î“Ã‡Ã¶') ?></span>
                                <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">
                                    <?= Html::encode($d['license_number'] ?? '') ?>
                                </span>
                            </div>
                            <div class="small text-muted font-mono-tabular" style="font-size: 0.74rem;">
                                <?= Html::encode($d['license_number'] ?? '') ?> â”¬â•– <?= Html::encode($d['delivery_code'] ?? 'Î“Ã‡Ã¶') ?>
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
                <?php $form = ActiveForm::begin([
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
/* Admin dispatch page JS Î“Ã‡Ã¶ delegates to unified kampuDeliveryAdmin module (kampudelivery-admin.js). */
document.addEventListener('DOMContentLoaded', () => {
    // Inject controller data into the unified state.
    kampuDeliveryAdmin.driversRaw = <?= json_encode(array_values($drivers ?? [])) ?>;
    kampuDeliveryAdmin.ordersRaw = <?= json_encode(array_values($queue ?? [])) ?>;

    // Wire search input.
    const searchInput = document.getElementById('adminSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            kampuDeliveryAdmin.renderDispatch();
        });
    }

    // Wire filter pills (status group Î“Ã‡Ã¶ single active).
    document.querySelectorAll('#statusFilterBar .kd-filter-pill').forEach(p => {
        p.addEventListener('click', function () {
            document.querySelectorAll('#statusFilterBar .kd-filter-pill').forEach(x => x.classList.remove('active'));
            this.classList.add('active');
            kampuDeliveryAdmin.renderDispatch();
        });
    });

    // Wire vehicle type pills (independent active group).
    document.querySelectorAll('.kd-filter-pill[data-vtype]').forEach(p => {
        p.addEventListener('click', function () {
            document.querySelectorAll('.kd-filter-pill[data-vtype]').forEach(x => x.classList.remove('active', 'btn-primary'));
            this.classList.add('active', 'btn-primary');
            kampuDeliveryAdmin.renderDispatch();
        });
    });

    // Bulk assign: gather checked deliveries + chosen driver, POST to assign-multiple.
    const bulkDriverSelect = document.getElementById('bulkDriverSelect');
    const bulkAssignBtn = document.getElementById('bulkAssignBtn');
    if (bulkAssignBtn) {
        bulkAssignBtn.addEventListener('click', function () {
            const boxes = document.querySelectorAll('.bulkSelect:checked');
            const ids = Array.from(boxes).map(b => b.value);
            const driverId = bulkDriverSelect ? bulkDriverSelect.value : null;
            if (!ids.length) { kampuDeliveryAdminToast('Select at least one delivery.', 'warning'); return; }
            if (!driverId) { kampuDeliveryAdminToast('Select a driver.', 'warning'); return; }
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '<?= Url::toRoute(['assign-multiple']) ?>';
            const csrfMeta = document.querySelector('meta[name="csrf-param"]');
            const csrfToken = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta && csrfToken) {
                const i = document.createElement('input'); i.type = 'hidden'; i.name = csrfMeta.getAttribute('content'); i.value = csrfToken.getAttribute('content'); form.appendChild(i);
            }
            const d = document.createElement('input'); d.type = 'hidden'; d.name = 'dispatch[driver_id]'; d.value = driverId; form.appendChild(d);
            const n = document.createElement('input'); n.type = 'hidden'; n.name = 'dispatch[note]'; n.value = 'Bulk assigned from dispatch queue'; form.appendChild(n);
            ids.forEach(id => {
                const i = document.createElement('input'); i.type = 'hidden'; i.name = 'dispatch[delivery_ids][]'; i.value = id; form.appendChild(i);
            });
            document.body.appendChild(form);
            form.submit();
        });
    }

    // Initial render.
    kampuDeliveryAdmin.renderDispatch();
});
</script>
</div>

