<?php

declare(strict_types=1);

/**
 * Driver cash collections list (Step 6).
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $provider
 * @var array $drivers
 * @var array $statuses
 * @var int $driverFilter
 */

use common\models\DriverCashCollection;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = 'Driver Cash Collections';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="card shadow-sm">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Driver Cash Collections</h5>
        <a class="btn btn-sm btn-light" href="<?= Url::toRoute(['driver-cash-collection/index', 'export' => 'csv']) ?>">Export CSV</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
        <div class="row g-2 mb-3">
            <div class="col-md-3">
                <label class="form-label visually-hidden">Driver</label>
                <select class="form-select" id="driver-filter">
                    <option value="">All drivers</option>
                    <?php foreach ($drivers as $d): ?>
                        <option value="<?= (int) $d['id'] ?>" <?= $driverFilter === (int) $d['id'] ? 'selected' : '' ?>>
                            <?= Html::encode($d['username'] ?? $d['driver_code'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button class="btn btn-outline-primary w-100" id="apply-filters">Filter</button>
            </div>
        </div>

        <?php if ($driverFilter > 0): ?>
            <div class="alert alert-info mb-3">
                Filtering by driver. <a href="<?= Url::toRoute(['index']) ?>">Clear filter</a>. Use
                <strong>Record collection</strong> below to log cash handed over by this driver;
                active COD deliveries for this driver are marked paid automatically.
            </div>
        <?php endif; ?>

        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#collection-modal">
                    Record collection
                </button>
            </div>
        </div>

        <?= GridView::widget([
            'dataProvider' => $provider,
            'filterModel' => null,
            'tableOptions' => ['class' => 'table table-hover align-middle'],
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],
                [
                    'attribute' => 'driver',
                    'value' => function ($m) {
                        return $m->driver ? $m->driver->driver_code : '—';
                    },
                ],
                [
                    'attribute' => 'amount',
                    'format' => 'html',
                    'value' => function ($m) {
                        return $m->currency . ' ' . number_format((float) $m->amount, 2);
                    },
                ],
                'receipt_no',
                [
                    'attribute' => 'status',
                    'format' => 'html',
                    'value' => function ($m) {
                        $map = DriverCashCollection::STATUS_MAP;
                        $classes = [10 => 'bg-primary', 20 => 'bg-success', 30 => 'bg-danger'];
                        $class = $classes[$m->status] ?? 'bg-secondary';
                        return Html::tag('span', $map[$m->status] ?? $m->status, ['class' => 'badge ' . $class]);
                    },
                ],
                'collected_at:datetime',
                [
                    'class' => 'yii\grid\ActionColumn',
                    'template' => '{deposit} {discrepancy}',
                    'buttons' => [
                        'deposit' => function ($url, $model) {
                            if ($model->status !== DriverCashCollection::STATUS_COLLECTED) {
                                return '';
                            }
                            return Html::a('Deposit', $url, [
                                'class' => 'dropdown-item',
                                'data' => ['confirm' => 'Mark this collection as deposited?', 'method' => 'post'],
                            ]);
                        },
                        'discrepancy' => function ($url, $model) {
                            if ($model->status !== DriverCashCollection::STATUS_COLLECTED) {
                                return '';
                            }
                            return Html::a('Discrepancy', $url, [
                                'class' => 'dropdown-item text-danger',
                                'data' => ['confirm' => 'Mark this collection as a discrepancy?', 'method' => 'post'],
                            ]);
                        },
                    ],
                ],
            ],
        ]); ?>
    </div>
</div>

<!-- Record collection modal -->
<div class="modal fade" id="collection-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Record cash collection</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="collection-form">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Driver</label>
                        <select class="form-select" name="driver_id" required>
                            <?php foreach ($drivers as $d): ?>
                                <option value="<?= (int) $d['id'] ?>">
                                    <?= Html::encode(($d['username'] ?? $d['driver_code'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount (USD)</label>
                        <div class="input-group"><span class="input-group-text">$</span>
                            <input type="number" class="form-control" name="amount" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Currency</label>
                        <select class="form-select" name="currency">
                            <option value="USD">USD</option>
                            <option value="KHR">KHR</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Receipt no.</label>
                        <input type="text" class="form-control" name="receipt_no">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Note</label>
                        <textarea class="form-control" name="note" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="collection-save">Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$createUrl = Url::toRoute(['driver-cash-collection/create']);
$this->registerJs('var SATYA_CASH_COLLECTION_CREATE_URL = ' . json_encode($createUrl, JSON_THROW_ON_ERROR) . ';', \yii\web\View::POS_END);
$this->registerJs(file_get_contents(__DIR__ . '/index.js'), \yii\web\View::POS_END);
?>
