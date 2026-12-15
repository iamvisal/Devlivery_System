<?php

declare(strict_types=1);

/**
 * Admin dashboard KPIs (Step 6).
 *
 * @var yii\web\View $this
 * @var string $rangeStart
 * @var string $rangeEnd
 * @var string $rangeLabel
 * @var string $range
 * @var string $rangeFrom
 * @var string $rangeTo
 * @var int $deliveriesInRange
 * @var int $statusPending
 * @var int $statusAssigned
 * @var int $statusInTransit
 * @var int $statusDelivered
 * @var int $statusFailed
 * @var float $rangeRevenue
 * @var float $outstanding
 * @var int $outstandingCount
 * @var float $cashCollection
 * @var int $deliveriesToday
 * @var int $activeDeliveries
 * @var int $availableDrivers
 * @var float $dailyRevenue
 * @var float $successRate
 * @var int $delivered
 * @var int $terminal
 */

use yii\bootstrap5\Html;

$this->title = 'Dashboard';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="card shadow-sm mb-3">
    <div class="card-body py-3">
        <form class="row g-2 align-items-end" method="get" action="<?= \yii\helpers\Url::toRoute(['dashboard/index']) ?>">
            <div class="col-auto">
                <label class="form-label small mb-1 fw-semibold"><?= Yii::t('app', 'Time range') ?></label>
                <select class="form-select form-select-sm w-auto" name="range" id="rangeSelect" onchange="document.getElementById('customRangeWrap').style.display = this.value==='custom' ? 'block' : 'none'; document.getElementById('customRangeWrapTo').style.display = this.value==='custom' ? 'block' : 'none'; this.form.submit();">
                    <option value="today" <?= $range === 'today' ? 'selected' : '' ?>>Today</option>
                    <option value="week" <?= $range === 'week' ? 'selected' : '' ?>>Last 7 days</option>
                    <option value="month" <?= $range === 'month' ? 'selected' : '' ?>>This month</option>
                    <option value="custom" <?= $range === 'custom' ? 'selected' : '' ?>>Custom</option>
                </select>
            </div>
            <div class="col-auto" id="customRangeWrap" style="<?= $range === 'custom' ? '' : 'display:none' ?>">
                <label class="form-label small mb-1 fw-semibold">From</label>
                <input type="date" class="form-control form-control-sm" name="from" value="<?= Html::encode($rangeFrom ?: substr($rangeStart, 0, 10)) ?>" />
            </div>
            <div class="col-auto" id="customRangeWrapTo" style="<?= $range === 'custom' ? '' : 'display:none' ?>">
                <label class="form-label small mb-1 fw-semibold">To</label>
                <input type="date" class="form-control form-control-sm" name="to" value="<?= Html::encode($rangeTo ?: substr($rangeEnd, 0, 10)) ?>" />
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-outline-primary">Apply</button>
            </div>
            <div class="col ms-auto text-end small text-muted">
                Showing: <strong><?= Html::encode($rangeLabel) ?></strong>
            </div>
        </form>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-3 col-md-6">
        <div class="card text-white shadow-sm h-100" style="background-color: var(--kd-cobalt, #005B96);">
            <div class="card-body">
                <p class="text-white-50 mb-1 small">Deliveries today</p>
                <h2 class="mb-0"><?= (int) $deliveriesToday ?></h2>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card text-white shadow-sm h-100" style="background-color: var(--kd-teal, #0D9488);">
            <div class="card-body">
                <p class="text-white-50 mb-1 small">Active deliveries</p>
                <h2 class="mb-0"><?= (int) $activeDeliveries ?></h2>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card text-white shadow-sm h-100" style="background-color: var(--kd-emerald, #0E8A5F);">
            <div class="card-body">
                <p class="text-white-50 mb-1 small">Available drivers</p>
                <h2 class="mb-0"><?= (int) $availableDrivers ?></h2>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card text-white shadow-sm h-100" style="background-color: var(--kd-navy, #0F172A);">
            <div class="card-body">
                <p class="text-white-50 mb-1 small">Daily revenue (USD)</p>
                <h2 class="mb-0">$<?= number_format($dailyRevenue, 2) ?></h2>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mt-4 align-items-stretch">
    <div class="col-12">
        <div class="d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-bold">Performance · <?= Html::encode($rangeLabel) ?></h6>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-light"><h6 class="mb-0">Deliveries in range</h6></div>
            <div class="card-body">
                <div class="display-5 fw-bold mb-2"><?= (int) $deliveriesInRange ?></div>
                <div class="row g-1 small">
                    <div class="col"><span class="badge text-bg-light border">Pending <?= (int) $statusPending ?></span></div>
                    <div class="col"><span class="badge text-bg-light border">Assigned <?= (int) $statusAssigned ?></span></div>
                    <div class="col"><span class="badge text-bg-light border">In&nbsp;transit <?= (int) $statusInTransit ?></span></div>
                    <div class="col"><span class="badge text-bg-light border">Delivered <?= (int) $statusDelivered ?></span></div>
                    <div class="col"><span class="badge text-bg-light border">Failed <?= (int) $statusFailed ?></span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-light"><h6 class="mb-0">Revenue in range (USD)</h6></div>
            <div class="card-body">
                <div class="display-6 fw-bold mb-1">$<?= number_format($rangeRevenue, 2) ?></div>
                <p class="text-muted small mb-2">Paid payments created in this range.</p>
                <div class="d-flex justify-content-between small">
                    <span class="text-muted">Cash / COD collected</span>
                    <span class="fw-semibold">$<?= number_format($cashCollection, 2) ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-light"><h6 class="mb-0">Outstanding payments</h6></div>
            <div class="card-body">
                <div class="display-6 fw-bold mb-1 text-warning">$<?= number_format($outstanding, 2) ?></div>
                <p class="text-muted small mb-0"><?= (int) $outstandingCount ?> payment(s) pending collection in this range.</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mt-4">
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-light">
                <h6 class="mb-0">Delivery success rate</h6>
            </div>
            <div class="card-body text-center">
                <div class="display-4 fw-bold mb-0" style="color: var(--kd-teal, #0D9488);"><?= number_format($successRate, 1) ?>%</div>
                <p class="text-muted small mb-0">
                    <?= (int) $delivered ?> delivered of
                    <?= (int) $terminal ?> terminal
                    (delivered / failed / returned / cancelled).
                </p>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-light">
                <h6 class="mb-0">Quick actions</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a class="btn btn-outline-primary" href="<?= \yii\helpers\Url::toRoute(['dispatch/index']) ?>">Dispatch floor</a>
                    <a class="btn btn-outline-primary" href="<?= \yii\helpers\Url::toRoute(['tracking/index']) ?>">Live tracking</a>
                    <a class="btn btn-outline-primary" href="<?= \yii\helpers\Url::toRoute(['payway-setting/index']) ?>">PayWay settings</a>
                    <a class="btn btn-outline-primary" href="<?= \yii\helpers\Url::toRoute(['report/index']) ?>">Reports</a>
                </div>
            </div>
        </div>
    </div>
</div>
