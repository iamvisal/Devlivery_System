<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $search */
/** @var array $customers */

use common\enums\OrderStatus;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = 'Orders';

$canManage = Yii::$app->user->can('orders.manage');
$totalCount = $dataProvider->getTotalCount();
$activeFilters = count(array_filter(
    [$search['q'] ?? '', $search['customer_id'] ?? '', $search['status'] ?? '', $search['date_from'] ?? '', $search['date_to'] ?? ''],
    static fn($v): bool => $v !== '' && $v !== null
));
?>

<div class="card dms-panel">

    <!-- Panel header -->
    <div class="dms-panel-head">
        <h2 class="dms-panel-title">
            All orders
            <span class="dms-panel-count"><?= Yii::$app->formatter->asInteger($totalCount) ?></span>
        </h2>
        <?php if ($canManage): ?>
            <a class="btn btn-primary" href="<?= Url::to(['create']) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> New order</a>
        <?php endif; ?>
    </div>

    <!-- Filters -->
    <div class="dms-filter-bar">
        <?php $form = ActiveForm::begin(['method' => 'get', 'action' => ['index'], 'options' => ['data-auto-submit' => true]]); ?>
        <div class="dms-filter-grid">
            <div class="dms-filter-search">
                <label class="form-label" for="orders-q">Search</label>
                <div class="dms-input-icon">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <?= Html::textInput('q', $search['q'] ?? '', ['class' => 'form-control', 'placeholder' => 'Order or tracking number', 'id' => 'orders-q']) ?>
                </div>
            </div>
            <div>
                <label class="form-label" for="orders-customer">Customer</label>
                <?= Html::dropDownList('customer_id', $search['customer_id'] ?? '', $customers, ['class' => 'form-select', 'prompt' => 'All customers', 'id' => 'orders-customer']) ?>
            </div>
            <div>
                <label class="form-label" for="orders-status">Status</label>
                <?= Html::dropDownList('status', $search['status'] ?? '', OrderStatus::labels(), ['class' => 'form-select', 'prompt' => 'All statuses', 'id' => 'orders-status']) ?>
            </div>
            <div>
                <label class="form-label" for="orders-from">From</label>
                <?= Html::input('date', 'date_from', $search['date_from'] ?? '', ['class' => 'form-control', 'id' => 'orders-from']) ?>
            </div>
            <div>
                <label class="form-label" for="orders-to">To</label>
                <?= Html::input('date', 'date_to', $search['date_to'] ?? '', ['class' => 'form-control', 'id' => 'orders-to']) ?>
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
            <?= Yii::$app->formatter->asInteger($totalCount) ?> <?= $totalCount === 1 ? 'result' : 'results' ?>
        </div>
    <?php endif; ?>

    <!-- Table -->
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'options' => ['class' => 'dms-grid'],
        'tableOptions' => ['class' => 'table table-hover dms-table dms-orders-index-table'],
        'layout' => "<div class=\"table-responsive\">{items}</div>\n<div class=\"dms-grid-footer\">{summary}{pager}</div>",
        'summaryOptions' => ['class' => 'dms-muted-text'],
        'emptyText' => '<div class="dms-empty"><i class="bi bi-inbox" aria-hidden="true"></i>'
            . ($activeFilters > 0 ? 'No orders match these filters.' : 'No orders yet.')
            . '</div>',
        'emptyTextOptions' => ['class' => 'dms-grid-empty'],
        'columns' => [
            [
                'attribute' => 'order_number',
                'label' => 'Order',
                'format' => 'raw',
                'value' => static fn ($model) => Html::a(Html::encode($model->order_number), ['view', 'id' => $model->id], ['class' => 'dms-order-link'])
                    . '<div class="dms-meta copy-value">' . Html::encode($model->tracking_number) . '</div>',
            ],
            [
                'label' => 'Customer',
                'value' => static fn ($model) => $model->customer?->customer_name ?? '—',
                'contentOptions' => ['class' => 'dms-col-customer'],
            ],
            [
                'attribute' => 'status',
                'format' => 'raw',
                'value' => static fn ($model) => '<span class="badge text-bg-' . Html::encode($model->getStatusBadge()) . '">' . Html::encode($model->getStatusLabel()) . '</span>',
            ],
            [
                'label' => 'Total',
                'value' => static fn ($model) => '$' . number_format((float) $model->total_amount, 2),
                'headerOptions' => ['class' => 'text-end'],
                'contentOptions' => ['class' => 'text-end dms-num fw-semibold'],
            ],
            [
                'label' => 'Payment',
                'format' => 'raw',
                'value' => static function ($model): string {
                    $payment = $model->payment;
                    if ($payment === null) {
                        return '<span class="dms-muted-text">—</span>';
                    }
                    return '<span class="badge text-bg-' . Html::encode($payment->getStatusBadge()) . '">' . Html::encode($payment->getStatusLabel()) . '</span>';
                },
            ],
            [
                'label' => 'Delivery',
                'format' => 'raw',
                'value' => static fn ($model) => $model->delivery !== null
                    ? '<span class="copy-value">' . Html::encode($model->delivery->delivery_number) . '</span>'
                    : '<span class="dms-muted-text">Not created</span>',
            ],
            [
                'attribute' => 'created_at',
                'label' => 'Created',
                'format' => 'raw',
                'value' => static fn ($model) => Html::encode(Yii::$app->formatter->asDate($model->created_at))
                    . '<div class="dms-meta">' . Html::encode(Yii::$app->formatter->asTime($model->created_at, 'short')) . '</div>',
                'contentOptions' => ['class' => 'text-nowrap'],
            ],
            [
                'class' => \yii\grid\ActionColumn::class,
                'header' => '<span class="visually-hidden">Actions</span>',
                'template' => '{view} {update}',
                'headerOptions' => ['class' => 'text-end'],
                'contentOptions' => ['class' => 'text-end text-nowrap dms-col-actions'],
                'buttons' => [
                    'view' => static fn ($url, $model) => Html::a('View', $url, [
                        'class' => 'btn btn-sm btn-light',
                        'title' => 'View order ' . $model->order_number,
                    ]),
                    'update' => static fn ($url, $model) => Yii::$app->user->can('orders.manage')
                        ? Html::a('<i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Edit</span>', $url, [
                            'class' => 'btn btn-sm btn-outline-secondary dms-btn-icon',
                            'title' => 'Edit order ' . $model->order_number,
                        ])
                        : '',
                ],
            ],
        ],
        'pager' => ['class' => \yii\bootstrap5\LinkPager::class],
    ]) ?>
</div>