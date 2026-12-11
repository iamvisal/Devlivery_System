<?php

declare(strict_types=1);

/**
 * Payments report (Step 6).
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $provider
 * @var array $range
 */

use common\models\Payment;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Payments Report');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Reports'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$fromDate = substr($range['from'], 0, 10);
$toDate = substr($range['to'], 0, 10);
$exportUrl = Url::toRoute(['report/payments', 'from' => $fromDate, 'to' => $toDate, 'export' => 'csv']);
$baseUrl = Url::toRoute(['report/payments']);
?>
<div class="card shadow-sm">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Payments Report</h5>
        <a class="btn btn-sm btn-light" href="<?= Html::encode($exportUrl) ?>">Export CSV</a>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label visually-hidden">From</label>
                <input type="date" class="form-control" value="<?= Html::encode($fromDate) ?>"
                       onchange="location.href='<?= Html::encode($baseUrl) ?>?from='+this.value+'&to=<?= Html::encode($toDate) ?>'">
            </div>
            <div class="col-md-3">
                <label class="form-label visually-hidden">To</label>
                <input type="date" class="form-control" value="<?= Html::encode($toDate) ?>"
                       onchange="location.href='<?= Html::encode($baseUrl) ?>?from=<?= Html::encode($fromDate) ?>&to='+this.value">
            </div>
        </div>

        <?php if ($provider->getTotalCount() === 0): ?>
            <div class="alert alert-info">No payments in this range.</div>
        <?php else: ?>
            <?= GridView::widget([
                'dataProvider' => $provider,
                'filterModel' => null,
                'tableOptions' => ['class' => 'table table-hover align-middle'],
                'columns' => [
                    'id',
                    [
                        'attribute' => 'delivery_code',
                        'value' => function ($m) {
                            return $m->delivery ? $m->delivery->delivery_code : '—';
                        },
                    ],
                    [
                        'attribute' => 'order_number',
                        'value' => function ($m) {
                            return ($m->delivery && $m->delivery->order) ? $m->delivery->order->order_number : '—';
                        },
                    ],
                    'payment_method',
                    'currency',
                    [
                        'attribute' => 'amount',
                        'value' => function ($m) {
                            return number_format((float) $m->amount, 2);
                        },
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'html',
                        'value' => function ($m) {
                            $map = Payment::STATUS_MAP;
                            $classes = [10 => 'bg-warning text-dark', 20 => 'bg-success', 30 => 'bg-danger', 40 => 'bg-secondary', 50 => 'bg-dark'];
                            $class = $classes[$m->status] ?? 'bg-secondary';
                            return Html::tag('span', $map[$m->status] ?? $m->status, ['class' => 'badge ' . $class]);
                        },
                    ],
                    'created_at:datetime',
                ],
            ]); ?>
        <?php endif; ?>
    </div>
</div>
