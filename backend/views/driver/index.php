<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $search */

use common\enums\DriverAvailability;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = 'Drivers';

$badge = static fn (string $status): string => match ($status) {
    DriverAvailability::AVAILABLE => 'success',
    DriverAvailability::ON_DELIVERY => 'info',
    DriverAvailability::OFFLINE => 'secondary',
    default => 'secondary',
};

$canManage = Yii::$app->user->can('drivers.manage');
$fmt = Yii::$app->formatter;
$totalCount = $dataProvider->getTotalCount();
$activeFilters = count(array_filter(
    [$search['q'] ?? '', $search['availability_status'] ?? ''],
    static fn($v): bool => $v !== '' && $v !== null
));

// Display-only: expiry state from the existing license_expiry value.
$expiryCell = static function ($date) use ($fmt): string {
    if (!$date) {
        return '<span class="dms-muted-text">—</span>';
    }
    $days = (int) floor((strtotime((string) $date) - strtotime('today')) / 86400);
    $html = Html::encode($fmt->asDate($date));
    if ($days < 0) {
        return $html . '<div class="dms-expiry is-expired"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Expired</div>';
    }
    if ($days <= 30) {
        return $html . '<div class="dms-expiry is-soon"><i class="bi bi-clock" aria-hidden="true"></i> ' . ($days === 0 ? 'Expires today' : 'In ' . $days . ($days === 1 ? ' day' : ' days')) . '</div>';
    }
    return $html;
};
?>

<div class="card dms-panel">

    <div class="dms-panel-head">
        <h2 class="dms-panel-title">
            All drivers
            <span class="dms-panel-count"><?= $fmt->asInteger($totalCount) ?></span>
        </h2>
        <?php if ($canManage): ?>
            <a class="btn btn-primary" href="<?= Url::to(['create']) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> New driver</a>
        <?php endif; ?>
    </div>

    <div class="dms-filter-bar">
        <?php $form = ActiveForm::begin(['method' => 'get', 'action' => ['index'], 'options' => ['data-auto-submit' => true]]); ?>
        <div class="dms-filter-grid dms-filter-grid--compact">
            <div>
                <label class="form-label" for="drivers-q">Search</label>
                <div class="dms-input-icon">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <?= Html::textInput('q', $search['q'] ?? '', ['class' => 'form-control', 'placeholder' => 'Name, username or license', 'id' => 'drivers-q']) ?>
                </div>
            </div>
            <div>
                <label class="form-label" for="drivers-availability">Availability</label>
                <?= Html::dropDownList('availability_status', $search['availability_status'] ?? '', DriverAvailability::labels(), ['class' => 'form-select', 'prompt' => 'All availability', 'id' => 'drivers-availability']) ?>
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
        'emptyText' => '<div class="dms-empty"><i class="bi bi-person-badge" aria-hidden="true"></i>'
            . ($activeFilters > 0 ? 'No drivers match these filters.' : 'No drivers yet.')
            . '</div>',
        'columns' => [
            [
                'label' => 'Driver',
                'format' => 'raw',
                'value' => static function ($model): string {
                    $name = $model->getDisplayName();
                    return '<div class="dms-person">'
                        . '<span class="dms-person-avatar">' . Html::encode(mb_strtoupper(mb_substr((string) $name, 0, 1))) . '</span>'
                        . '<div class="min-w-0">'
                        . Html::a(Html::encode($name), ['view', 'id' => $model->id], ['class' => 'dms-order-link'])
                        . '<div class="dms-meta copy-value">' . Html::encode($model->license_number) . '</div>'
                        . '</div></div>';
                },
            ],
            [
                'label' => 'Phone',
                'format' => 'raw',
                'value' => static fn ($model) => $model->user?->profile?->phone
                    ? Html::encode($model->user->profile->phone)
                    : '<span class="dms-muted-text">—</span>',
                'contentOptions' => ['class' => 'text-nowrap'],
            ],
            [
                'label' => 'Vehicle',
                'format' => 'raw',
                'value' => static fn ($model) => $model->activeDriverVehicle?->vehicle?->plate_number !== null
                    ? '<span class="dms-plate">' . Html::encode($model->activeDriverVehicle->vehicle->plate_number) . '</span>'
                    : '<span class="dms-muted-text">Not assigned</span>',
            ],
            [
                'label' => 'Availability',
                'format' => 'raw',
                'value' => static fn ($model) => '<span class="badge text-bg-' . $badge($model->availability_status) . '">' . Html::encode(DriverAvailability::labels()[$model->availability_status] ?? $model->availability_status) . '</span>',
            ],
            [
                'attribute' => 'license_expiry',
                'label' => 'License expiry',
                'format' => 'raw',
                'value' => static fn ($model) => $expiryCell($model->license_expiry),
                'contentOptions' => ['class' => 'text-nowrap'],
            ],
            [
                'class' => \yii\grid\ActionColumn::class,
                'header' => '<span class="visually-hidden">Actions</span>',
                'template' => '{view} {update} {delete}',
                'contentOptions' => ['class' => 'text-end text-nowrap dms-col-actions'],
                'buttons' => [
                    'view' => static fn ($url, $model) => Html::a('View', $url, [
                        'class' => 'btn btn-sm btn-light',
                        'title' => 'View driver ' . $model->getDisplayName(),
                    ]),
                    'update' => static fn ($url, $model) => Yii::$app->user->can('drivers.manage')
                        ? Html::a('<i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Edit</span>', $url, [
                            'class' => 'btn btn-sm btn-outline-secondary dms-btn-icon',
                            'title' => 'Edit driver',
                        ])
                        : '',
                    'delete' => static fn ($url, $model) => Yii::$app->user->can('drivers.manage')
                        ? Html::a('<i class="bi bi-trash3" aria-hidden="true"></i><span class="visually-hidden">Delete</span>', $url, [
                            'class' => 'btn btn-sm btn-outline-danger dms-btn-icon',
                            'title' => 'Delete driver',
                            'data-confirm' => 'Delete this driver and their login?',
                            'data-method' => 'post',
                        ])
                        : '',
                ],
            ],
        ],
        'pager' => ['class' => \yii\bootstrap5\LinkPager::class],
    ]) ?>
</div>
