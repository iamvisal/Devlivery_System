<?php

declare(strict_types=1);

/**
 * Delivery status breakdown report.
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $provider
 * @var array $counts   status int => count
 * @var array $range
 */

use common\models\Delivery;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Deliveries Report');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Reports'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$fromDate = substr($range['from'], 0, 10);
$toDate = substr($range['to'], 0, 10);
$exportUrl = Url::toRoute(['report/deliveries', 'from' => $fromDate, 'to' => $toDate, 'export' => 'csv']);
$baseUrl = Url::toRoute(['report/deliveries']);
$statusClasses = [
    10 => 'bg-secondary',
    20 => 'bg-info',
    30 => 'bg-info',
    40 => 'bg-primary',
    50 => 'bg-primary',
    60 => 'bg-warning text-dark',
    70 => 'bg-warning text-dark',
    80 => 'bg-warning text-dark',
    90 => 'bg-info',
    100 => 'bg-success',
    110 => 'bg-danger',
    120 => 'bg-danger',
    130 => 'bg-dark',
];
?>
<div class="card shadow-sm">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><?= Yii::t('app', 'Deliveries Report') ?></h5>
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

        <div class="d-flex flex-wrap gap-2 mb-3">
            <?php foreach (Delivery::STATUS_MAP as $status => $label): ?>
                <span class="badge <?= $statusClasses[$status] ?? 'bg-secondary' ?>">
                    <?= Html::encode($label) ?>: <?= (int) ($counts[$status] ?? 0) ?>
                </span>
            <?php endforeach; ?>
        </div>

        <?php if ($provider->getTotalCount() === 0): ?>
            <div class="alert alert-info"><?= Yii::t('app', 'No deliveries in this range.') ?></div>
        <?php else: ?>
            <?= GridView::widget([
                'dataProvider' => $provider,
                'filterModel' => null,
                'tableOptions' => ['class' => 'table table-hover align-middle'],
                'columns' => [
                    [
                        'attribute' => 'delivery_code',
                        'format' => 'html',
                        'value' => function ($m) {
                            return Html::a(Html::encode($m->delivery_code), ['delivery/view', 'id' => $m->id]);
                        },
                    ],
                    [
                        'attribute' => 'order_number',
                        'value' => function ($m) {
                            return $m->order ? $m->order->order_number : '—';
                        },
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'html',
                        'value' => function ($m) use ($statusClasses) {
                            $map = Delivery::STATUS_MAP;
                            $class = $statusClasses[$m->status] ?? 'bg-secondary';
                            return Html::tag('span', $map[$m->status] ?? $m->status, ['class' => 'badge ' . $class]);
                        },
                    ],
                    [
                        'attribute' => 'fee',
                        'value' => function ($m) {
                            return $m->currency . ' ' . number_format((float) $m->fee, 2);
                        },
                    ],
                    'created_at:datetime',
                ],
            ]); ?>
        <?php endif; ?>
    </div>
</div>
