<?php

declare(strict_types=1);

/**
 * Payments list (Step 6).
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $provider
 * @var array $methods
 * @var array $statuses
 * @var string $methodFilter
 * @var string $statusFilter
 */

use common\models\Payment;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = 'Payments';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="card shadow-sm">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Payments</h5>
        <a class="btn btn-sm btn-light" href="<?= Url::toRoute(['report/payments', 'export' => 'csv']) ?>">Export CSV</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
        <div class="row g-2 mb-3">
            <div class="col-md-3">
                <label class="form-label visually-hidden">Method</label>
                <select class="form-select" id="method-filter">
                    <option value="">All methods</option>
                    <?php foreach ($methods as $value => $label): ?>
                        <option value="<?= Html::encode($value) ?>" <?= $methodFilter === $value ? 'selected' : '' ?>>
                            <?= Html::encode($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label visually-hidden">Status</label>
                <select class="form-select" id="status-filter">
                    <option value="">All statuses</option>
                    <?php foreach ($statuses as $value => $label): ?>
                        <option value="<?= Html::encode($value) ?>" <?= $statusFilter === $value ? 'selected' : '' ?>>
                            <?= Html::encode($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button class="btn btn-outline-primary w-100" id="apply-filters">Filter</button>
            </div>
        </div>

        <?= GridView::widget([
            'dataProvider' => $provider,
            'filterModel' => null,
            'tableOptions' => ['class' => 'table table-hover align-middle'],
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],
                [
                    'attribute' => 'id',
                    'format' => 'html',
                    'value' => function ($m) {
                        return Html::a('#' . $m->id, Url::toRoute(['payment/view', 'id' => $m->id]));
                    },
                ],
                [
                    'attribute' => 'delivery_code',
                    'value' => function ($m) {
                        return $m->delivery ? $m->delivery->delivery_code : '—';
                    },
                ],
                [
                    'attribute' => 'order_number',
                    'value' => function ($m) {
                        return $m->delivery && $m->delivery->order ? $m->delivery->order->order_number : '—';
                    },
                ],
                'payment_method',
                [
                    'attribute' => 'amount',
                    'format' => 'html',
                    'value' => function ($m) {
                        return $m->currency . ' ' . number_format((float) $m->amount, 2);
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
                'currency',
                'created_at:datetime',
            ],
        ]); ?>
    </div>
</div>

<?php
$this->registerJs(file_get_contents(__DIR__ . '/index.js'), \yii\web\View::POS_END);
?>
