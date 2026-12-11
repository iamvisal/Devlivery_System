<?php

declare(strict_types=1);

/**
 * Admin dashboard KPIs (Step 6).
 *
 * @var yii\web\View $this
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
