<?php

declare(strict_types=1);

/**
 * Operating expenses report.
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $provider
 * @var array $range
 */

use common\models\Expense;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Expenses Report');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Reports'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$fromDate = substr($range['from'], 0, 10);
$toDate = substr($range['to'], 0, 10);
$exportUrl = Url::toRoute(['report/expenses', 'from' => $fromDate, 'to' => $toDate, 'export' => 'csv']);
$baseUrl = Url::toRoute(['report/expenses']);
$statusClasses = [
    Expense::STATUS_PENDING => 'bg-warning text-dark',
    Expense::STATUS_APPROVED => 'bg-info',
    Expense::STATUS_REJECTED => 'bg-danger',
    Expense::STATUS_PAID => 'bg-success',
];
?>
<div class="card shadow-sm">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><?= Yii::t('app', 'Expenses Report') ?></h5>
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

        <?php if ($provider->getTotalCount() === 0): ?>
            <div class="alert alert-info"><?= Yii::t('app', 'No expenses in this range.') ?></div>
        <?php else: ?>
            <?= GridView::widget([
                'dataProvider' => $provider,
                'filterModel' => null,
                'tableOptions' => ['class' => 'table table-hover align-middle'],
                'columns' => [
                    'id',
                    'category',
                    [
                        'attribute' => 'amount',
                        'value' => function ($m) {
                            return $m->currency . ' ' . number_format((float) $m->amount, 2);
                        },
                    ],
                    [
                        'attribute' => 'reference_no',
                        'label' => Yii::t('app', 'Reference No'),
                        'value' => function ($m) {
                            return $m->reference_no ?? '—';
                        },
                    ],
                    [
                        'attribute' => 'paid_by',
                        'label' => Yii::t('app', 'Paid By'),
                        'value' => function ($m) {
                            return ($m->paidBy && $m->paidBy->username) ? $m->paidBy->username : '—';
                        },
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'html',
                        'value' => function ($m) use ($statusClasses) {
                            $map = Expense::STATUS_MAP;
                            $class = $statusClasses[$m->status] ?? 'bg-secondary';
                            return Html::tag('span', $map[$m->status] ?? $m->status, ['class' => 'badge ' . $class]);
                        },
                    ],
                    'expense_date:date',
                ],
            ]); ?>
        <?php endif; ?>
    </div>
</div>
