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
        <div class="card bg-primary text-white shadow-sm h-100">
            <div class="card-body">
                <p class="text-white-50 mb-1 small">Deliveries today</p>
                <h2 class="mb-0"><?= (int) $deliveriesToday ?></h2>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card bg-info text-white shadow-sm h-100">
            <div class="card-body">
                <p class="text-white-50 mb-1 small">Active deliveries</p>
                <h2 class="mb-0"><?= (int) $activeDeliveries ?></h2>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card bg-success text-white shadow-sm h-100">
            <div class="card-body">
                <p class="text-white-50 mb-1 small">Available drivers</p>
                <h2 class="mb-0"><?= (int) $availableDrivers ?></h2>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card bg-dark text-white shadow-sm h-100">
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
                <h1 class="display-4 fw-bold text-primary mb-0"><?= number_format($successRate, 1) ?>%</h1>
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
