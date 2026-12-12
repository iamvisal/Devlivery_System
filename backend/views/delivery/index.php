<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $search */

use common\enums\DeliveryStatus;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = 'Deliveries';

$totalCount = $dataProvider->getTotalCount();
$activeFilters = count(array_filter(
    [$search['q'] ?? '', $search['status'] ?? ''],
    static fn($v): bool => $v !== '' && $v !== null
));
$fmt = Yii::$app->formatter;
$dateCell = static function ($value) use ($fmt): string {
    if (!$value) {
        return '<span class="dms-muted-text">—</span>';
    }
    return Html::encode($fmt->asDate($value)) . '<div class="dms-meta">' . Html::encode($fmt->asTime($value, 'short')) . '</div>';
};
?>

<div class="card dms-panel">

    <div class="dms-panel-head">
        <h2 class="dms-panel-title">
            All deliveries
            <span class="dms-panel-count"><?= $fmt->asInteger($totalCount) ?></span>
        </h2>
        <?php if (Yii::$app->user->can('deliveries.assign')): ?>
            <a class="btn btn-outline-primary" href="<?= Url::to(['assignments']) ?>"><i class="bi bi-person-check" aria-hidden="true"></i> Assignment board</a>
        <?php endif; ?>
    </div>

    <div class="dms-filter-bar">
        <?php $form = ActiveForm::begin(['method' => 'get', 'action' => ['index'], 'options' => ['data-auto-submit' => true]]); ?>
        <div class="dms-filter-grid dms-filter-grid--compact">
            <div>
                <label class="form-label" for="deliveries-q">Search</label>
                <div class="dms-input-icon">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <?= Html::textInput('q', $search['q'] ?? '', ['class' => 'form-control', 'placeholder' => 'Delivery, order or tracking number', 'id' => 'deliveries-q']) ?>
                </div>
            </div>
            <div>
                <label class="form-label" for="deliveries-status">Status</label>
                <?= Html::dropDownList('status', $search['status'] ?? '', DeliveryStatus::labels(), ['class' => 'form-select', 'prompt' => 'All statuses', 'id' => 'deliveries-status']) ?>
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
        'tableOptions' => ['class' => 'table table-hover dms-table dms-list-table', 'style' => 'min-width:960px'],
        'layout' => "<div class=\"table-responsive\">{items}</div>\n<div class=\"dms-grid-footer\">{summary}{pager}</div>",
        'summaryOptions' => ['class' => 'dms-muted-text'],
        'emptyText' => '<div class="dms-empty"><i class="bi bi-truck" aria-hidden="true"></i>'
            . ($activeFilters > 0 ? 'No deliveries match these filters.' : 'No deliveries yet.')
            . '</div>',
        'columns' => [
            [
                'attribute' => 'delivery_number',
                'label' => 'Delivery',
                'format' => 'raw',
                'value' => static fn ($model) => Html::a(Html::encode($model->delivery_number), ['view', 'id' => $model->id], ['class' => 'dms-order-link'])
                    . '<div class="dms-meta">' . Html::encode($model->order?->order_number ?? '') . '</div>',
            ],
            [
                'label' => 'Customer',
                'value' => static fn ($model) => $model->order?->customer?->customer_name ?? '—',
                'contentOptions' => ['class' => 'dms-col-customer'],
            ],
            [
                'attribute' => 'status',
                'format' => 'raw',
                'value' => static fn ($model) => '<span class="badge text-bg-' . Html::encode($model->getStatusBadge()) . '">' . Html::encode($model->getStatusLabel()) . '</span>',
            ],
            [
                'label' => 'Driver',
                'format' => 'raw',
                'value' => static function ($model): string {
                    $name = $model->activeAssignment?->driver?->getDisplayName();
                    if ($name === null) {
                        return '<span class="dms-unassigned"><i class="bi bi-person-dash" aria-hidden="true"></i> Unassigned</span>';
                    }
                    return '<span class="dms-person"><span class="dms-person-avatar">' . Html::encode(mb_strtoupper(mb_substr($name, 0, 1))) . '</span><span class="dms-person-name">' . Html::encode($name) . '</span></span>';
                },
            ],
            [
                'label' => 'Vehicle',
                'format' => 'raw',
                'value' => static fn ($model) => $model->activeAssignment?->vehicle?->plate_number !== null
                    ? '<span class="dms-plate">' . Html::encode($model->activeAssignment->vehicle->plate_number) . '</span>'
                    : '<span class="dms-muted-text">—</span>',
            ],
            [
                'label' => 'Scheduled',
                'format' => 'raw',
                'value' => static fn ($model) => $dateCell($model->scheduled_at),
                'contentOptions' => ['class' => 'text-nowrap'],
            ],
            [
                'label' => 'Delivered',
                'format' => 'raw',
                'value' => static fn ($model) => $dateCell($model->delivered_at),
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
                        'title' => 'View delivery ' . $model->delivery_number,
                    ]),
                ],
            ],
        ],
        'pager' => ['class' => \yii\bootstrap5\LinkPager::class],
    ]) ?>
</div>