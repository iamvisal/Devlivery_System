<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $search */

use common\enums\PaymentMethod;
use common\enums\PaymentStatus;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = 'Payments';

$fmt = Yii::$app->formatter;
$totalCount = $dataProvider->getTotalCount();
$activeFilters = count(array_filter(
    [$search['q'] ?? '', $search['payment_status'] ?? '', $search['payment_method'] ?? ''],
    static fn($v): bool => $v !== '' && $v !== null
));

// Display-only icon picked from the method label.
$methodIcon = static function (string $label): string {
    $l = mb_strtolower($label);
    return match (true) {
        str_contains($l, 'cash') || str_contains($l, 'cod') => 'bi-cash-stack',
        str_contains($l, 'qr') || str_contains($l, 'khqr') => 'bi-qr-code',
        str_contains($l, 'card') => 'bi-credit-card',
        str_contains($l, 'bank') || str_contains($l, 'transfer') || str_contains($l, 'aba') => 'bi-bank',
        str_contains($l, 'wallet') || str_contains($l, 'mobile') => 'bi-phone',
        default => 'bi-wallet2',
    };
};
?>

<div class="card dms-panel">

    <div class="dms-panel-head">
        <h2 class="dms-panel-title">
            All payments
            <span class="dms-panel-count"><?= $fmt->asInteger($totalCount) ?></span>
        </h2>
    </div>

    <div class="dms-filter-bar">
        <?php $form = ActiveForm::begin(['method' => 'get', 'action' => ['index'], 'options' => ['data-auto-submit' => true]]); ?>
        <div class="dms-filter-grid dms-filter-grid--three">
            <div>
                <label class="form-label" for="payments-q">Order number</label>
                <div class="dms-input-icon">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <?= Html::textInput('q', $search['q'] ?? '', ['class' => 'form-control', 'placeholder' => 'Search order', 'id' => 'payments-q']) ?>
                </div>
            </div>
            <div>
                <label class="form-label" for="payments-status">Status</label>
                <?= Html::dropDownList('payment_status', $search['payment_status'] ?? '', PaymentStatus::labels(), ['class' => 'form-select', 'prompt' => 'All statuses', 'id' => 'payments-status']) ?>
            </div>
            <div>
                <label class="form-label" for="payments-method">Method</label>
                <?= Html::dropDownList('payment_method', $search['payment_method'] ?? '', PaymentMethod::labels(), ['class' => 'form-select', 'prompt' => 'All methods', 'id' => 'payments-method']) ?>
            </div>
            <div class="dms-filter-actions">
                <?= Html::submitButton('<i class="bi bi-funnel" aria-hidden="true"></i> Filter', ['class' => 'btn btn-primary', 'encode' => false]) ?>
                <?= Html::a('Reset', ['index'], ['class' => 'btn btn-light' . ($activeFilters === 0 ? ' disabled' : ''), 'aria-disabled' => $activeFilters === 0 ? 'true' : null]) ?>
            </div>
        </div>
        <?php ActiveForm::end(); ?>
    </div>

    <?php if ($activeFilters > 0): ?>
        <div class="dms-filter-note">
            <i class="bi bi-funnel-fill" aria-hidden="true"></i>
            <?= $activeFilters ?> <?= $activeFilters === 1 ? 'filter' : 'filters' ?> applied ·
            <?= $fmt->asInteger($totalCount) ?> <?= $totalCount === 1 ? 'result' : 'results' ?>
        </div>
    <?php endif; ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'options' => ['class' => 'dms-grid'],
        'tableOptions' => ['class' => 'table table-hover dms-table dms-list-table', 'style' => 'min-width:820px'],
        'layout' => "<div class=\"table-responsive\">{items}</div>\n<div class=\"dms-grid-footer\">{summary}{pager}</div>",
        'summaryOptions' => ['class' => 'dms-muted-text'],
        'emptyText' => '<div class="dms-empty"><i class="bi bi-credit-card" aria-hidden="true"></i>'
            . ($activeFilters > 0 ? 'No payments match these filters.' : 'No payments yet.')
            . '</div>',
        'columns' => [
            [
                'label' => 'Order',
                'format' => 'raw',
                'value' => static fn ($model) => ($model->order !== null
                        ? Html::a(Html::encode($model->order->order_number), ['/order/view', 'id' => $model->order_id], ['class' => 'dms-order-link'])
                        : '<span class="dms-muted-text">—</span>')
                    . '<div class="dms-meta">Payment #' . (int) $model->id . '</div>',
            ],
            [
                'label' => 'Customer',
                'value' => static fn ($model) => $model->order?->customer?->customer_name ?? '—',
                'contentOptions' => ['class' => 'dms-col-customer'],
            ],
            [
                'attribute' => 'amount',
                'value' => static fn ($model) => '$' . number_format((float) $model->amount, 2),
                'headerOptions' => ['class' => 'text-end'],
                'contentOptions' => ['class' => 'text-end dms-num fw-semibold'],
            ],
            [
                'attribute' => 'payment_method',
                'label' => 'Method',
                'format' => 'raw',
                'value' => static function ($model) use ($methodIcon): string {
                    $label = (string) $model->getMethodLabel();
                    return '<span class="dms-method"><i class="bi ' . $methodIcon($label) . '" aria-hidden="true"></i>' . Html::encode($label) . '</span>';
                },
            ],
            [
                'attribute' => 'payment_status',
                'label' => 'Status',
                'format' => 'raw',
                'value' => static fn ($model) => '<span class="badge text-bg-' . Html::encode($model->getStatusBadge()) . '">' . Html::encode($model->getStatusLabel()) . '</span>',
            ],
            [
                'label' => 'Paid at',
                'format' => 'raw',
                'value' => static fn ($model) => $model->paid_at
                    ? Html::encode($fmt->asDate($model->paid_at)) . '<div class="dms-meta">' . Html::encode($fmt->asTime($model->paid_at, 'short')) . '</div>'
                    : '<span class="dms-muted-text">Not paid</span>',
                'contentOptions' => ['class' => 'text-nowrap'],
            ],
            [
                'class' => \yii\grid\ActionColumn::class,
                'header' => '<span class="visually-hidden">Actions</span>',
                'template' => '{view}',
                'contentOptions' => ['class' => 'text-end text-nowrap'],
                'buttons' => [
                    'view' => static fn ($url, $model) => Html::a('View', $url, [
                        'class' => 'btn btn-sm btn-light',
                        'title' => 'View payment #' . (int) $model->id,
                    ]),
                ],
            ],
        ],
        'pager' => ['class' => \yii\bootstrap5\LinkPager::class],
    ]) ?>
</div>
