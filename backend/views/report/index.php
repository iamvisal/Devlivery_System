<?php

declare(strict_types=1);

/**
 * Report picker (Step 6).
 *
 * @var yii\web\View $this
 */

use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = 'Reports';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="card shadow-sm">
    <div class="card-header bg-dark text-white">
        <h5 class="mb-0">Reports &amp; Exports</h5>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-4">
            Finance &amp; operations reports. Each report supports a date range
            (defaults to today, UTC) and can be exported to CSV.
        </p>

        <div class="row g-3">
            <div class="col-md-4">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <h6 class="fw-bold">Payments</h6>
                        <p class="text-muted small mb-3">All payments by method, amount, status.</p>
                        <a class="btn btn-outline-primary w-100"
                           href="<?= Url::toRoute(['report/payments']) ?>">Open report</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <h6 class="fw-bold">Driver cash collections</h6>
                        <p class="text-muted small mb-3">Cash handed over by drivers (+ COD matching).</p>
                        <a class="btn btn-outline-primary w-100"
                           href="<?= Url::toRoute(['report/cash']) ?>">Open report</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <h6 class="fw-bold">Operating expenses</h6>
                        <p class="text-muted small mb-3">Fuel, maintenance, rental, bonuses.</p>
                        <a class="btn btn-outline-primary w-100"
                           href="<?= Url::toRoute(['report/expenses']) ?>">Open report</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <h6 class="fw-bold">Revenue</h6>
                        <p class="text-muted small mb-3">Revenue by day (USD-converted).</p>
                        <a class="btn btn-outline-primary w-100"
                           href="<?= Url::toRoute(['report/revenue']) ?>">Open report</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <h6 class="fw-bold">Deliveries</h6>
                        <p class="text-muted small mb-3">Delivery status breakdown.</p>
                        <a class="btn btn-outline-primary w-100"
                           href="<?= Url::toRoute(['report/deliveries']) ?>">Open report</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
