<?php

declare(strict_types=1);

/**
 * Revenue report (paid payments, by day).
 *
 * @var yii\web\View $this
 * @var array $daily      List of ['day' => string, 'usd' => float, 'count' => int]
 * @var float $grandTotal
 * @var array $range
 */

use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Revenue Report');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Reports'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$fromDate = substr($range['from'], 0, 10);
$toDate = substr($range['to'], 0, 10);
$exportUrl = Url::toRoute(['report/revenue', 'from' => $fromDate, 'to' => $toDate, 'export' => 'csv']);
$baseUrl = Url::toRoute(['report/revenue']);
$paymentCount = 0;
foreach ($daily as $row) {
    $paymentCount += (int) $row['count'];
}
?>
<div class="card shadow-sm">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><?= Yii::t('app', 'Revenue Report') ?></h5>
        <a class="btn btn-sm btn-light" href="<?= Html::encode($exportUrl) ?>"><?= Yii::t('app', 'Export CSV') ?></a>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label visually-hidden"><?= Yii::t('app', 'From') ?></label>
                <input type="date" class="form-control" value="<?= Html::encode($fromDate) ?>"
                       onchange="location.href='<?= Html::encode($baseUrl) ?>?from='+this.value+'&to=<?= Html::encode($toDate) ?>'">
            </div>
            <div class="col-md-3">
                <label class="form-label visually-hidden"><?= Yii::t('app', 'To') ?></label>
                <input type="date" class="form-control" value="<?= Html::encode($toDate) ?>"
                       onchange="location.href='<?= Html::encode($baseUrl) ?>?from=<?= Html::encode($fromDate) ?>&to='+this.value">
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="p-3 rounded" style="background-color: var(--kd-cobalt-soft, #EBF4FA);">
                    <div class="text-muted small"><?= Yii::t('app', 'Total revenue (USD, paid)') ?></div>
                    <div class="fs-3 fw-bold font-mono-tabular">$<?= number_format($grandTotal, 2) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded" style="background-color: var(--kd-teal-soft, #F0FDFA);">
                    <div class="text-muted small"><?= Yii::t('app', 'Paid payments') ?></div>
                    <div class="fs-3 fw-bold font-mono-tabular"><?= (int) $paymentCount ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded" style="background-color: var(--kd-amber-soft, #FFFBEB);">
                    <div class="text-muted small"><?= Yii::t('app', 'Days with revenue') ?></div>
                    <div class="fs-3 fw-bold font-mono-tabular"><?= count($daily) ?></div>
                </div>
            </div>
        </div>

        <?php if (count($daily) === 0): ?>
            <div class="alert alert-info"><?= Yii::t('app', 'No paid revenue in this range.') ?></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                    <tr>
                        <th><?= Yii::t('app', 'Day') ?></th>
                        <th class="text-end"><?= Yii::t('app', 'Payments') ?></th>
                        <th class="text-end"><?= Yii::t('app', 'Revenue (USD)') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($daily as $row): ?>
                        <tr>
                            <td><?= Html::encode($row['day']) ?></td>
                            <td class="text-end font-mono-tabular"><?= (int) $row['count'] ?></td>
                            <td class="text-end font-mono-tabular">$<?= number_format((float) $row['usd'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="table-light fw-bold">
                        <td><?= Yii::t('app', 'Total') ?></td>
                        <td class="text-end font-mono-tabular"><?= (int) $paymentCount ?></td>
                        <td class="text-end font-mono-tabular">$<?= number_format($grandTotal, 2) ?></td>
                    </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
