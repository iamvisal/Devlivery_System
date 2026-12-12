<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $search */

use common\enums\VehicleStatus;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = 'Vehicles';

$badge = static fn (string $status): string => match ($status) {
    VehicleStatus::AVAILABLE => 'success',
    VehicleStatus::IN_USE => 'info',
    VehicleStatus::MAINTENANCE => 'warning',
    VehicleStatus::INACTIVE => 'secondary',
    default => 'secondary',
};

// Display-only icon picked from the free-text vehicle_type.
$typeIcon = static function (?string $type): string {
    $t = mb_strtolower((string) $type);
    return match (true) {
        str_contains($t, 'motor') || str_contains($t, 'bike') || str_contains($t, 'scooter') => 'bi-bicycle',
        str_contains($t, 'truck') || str_contains($t, 'lorry') => 'bi-truck-front',
        str_contains($t, 'van') => 'bi-truck',
        str_contains($t, 'car') || str_contains($t, 'sedan') || str_contains($t, 'pickup') => 'bi-car-front',
        default => 'bi-truck',
    };
};

$canManage = Yii::$app->user->can('vehicles.manage');
$fmt = Yii::$app->formatter;
$totalCount = $dataProvider->getTotalCount();
$activeFilters = count(array_filter(
    [$search['q'] ?? '', $search['status'] ?? ''],
    static fn($v): bool => $v !== '' && $v !== null
));
?>

<div class="card dms-panel">

    <div class="dms-panel-head">
        <h2 class="dms-panel-title">
            All vehicles
            <span class="dms-panel-count"><?= $fmt->asInteger($totalCount) ?></span>
        </h2>
        <?php if ($canManage): ?>
            <a class="btn btn-primary" href="<?= Url::to(['create']) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> New vehicle</a>
        <?php endif; ?>
    </div>

    <div class="dms-filter-bar">
        <?php $form = ActiveForm::begin(['method' => 'get', 'action' => ['index'], 'options' => ['data-auto-submit' => true]]); ?>
        <div class="dms-filter-grid dms-filter-grid--compact">
            <div>
                <label class="form-label" for="vehicles-q">Search</label>
                <div class="dms-input-icon">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <?= Html::textInput('q', $search['q'] ?? '', ['class' => 'form-control', 'placeholder' => 'Plate or type', 'id' => 'vehicles-q']) ?>
                </div>
            </div>
            <div>
                <label class="form-label" for="vehicles-status">Status</label>
                <?= Html::dropDownList('status', $search['status'] ?? '', VehicleStatus::labels(), ['class' => 'form-select', 'prompt' => 'All statuses', 'id' => 'vehicles-status']) ?>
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
        'tableOptions' => ['class' => 'table table-hover dms-table dms-list-table', 'style' => 'min-width:760px'],
        'layout' => "<div class=\"table-responsive\">{items}</div>\n<div class=\"dms-grid-footer\">{summary}{pager}</div>",
        'summaryOptions' => ['class' => 'dms-muted-text'],
        'emptyText' => '<div class="dms-empty"><i class="bi bi-truck" aria-hidden="true"></i>'
            . ($activeFilters > 0 ? 'No vehicles match these filters.' : 'No vehicles yet.')
            . '</div>',
        'columns' => [
            [
                'attribute' => 'plate_number',
                'label' => 'Vehicle',
                'format' => 'raw',
                'value' => static fn ($model) => '<div class="dms-person">'
                    . '<span class="dms-vehicle-icon"><i class="bi ' . $typeIcon($model->vehicle_type) . '" aria-hidden="true"></i></span>'
                    . Html::a('<span class="dms-plate">' . Html::encode($model->plate_number) . '</span>', ['view', 'id' => $model->id], ['class' => 'dms-plate-link', 'title' => 'View vehicle ' . $model->plate_number])
                    . '</div>',
            ],
            [
                'attribute' => 'vehicle_type',
                'format' => 'raw',
                'value' => static fn ($model) => $model->vehicle_type !== null && $model->vehicle_type !== ''
                    ? Html::encode($model->vehicle_type)
                    : '<span class="dms-muted-text">—</span>',
            ],
            [
                'attribute' => 'model',
                'format' => 'raw',
                'value' => static fn ($model) => $model->model
                    ? Html::encode($model->model)
                    : '<span class="dms-muted-text">—</span>',
            ],
            [
                'label' => 'Driver',
                'format' => 'raw',
                'value' => static function ($model): string {
                    $name = $model->activeDriverVehicle?->driver?->getDisplayName();
                    if ($name === null) {
                        return '<span class="dms-muted-text">Not assigned</span>';
                    }
                    return '<span class="dms-person"><span class="dms-person-avatar">' . Html::encode(mb_strtoupper(mb_substr((string) $name, 0, 1))) . '</span><span class="dms-person-name">' . Html::encode($name) . '</span></span>';
                },
            ],
            [
                'attribute' => 'status',
                'format' => 'raw',
                'value' => static fn ($model) => '<span class="badge text-bg-' . $badge($model->status) . '">' . Html::encode(VehicleStatus::labels()[$model->status] ?? $model->status) . '</span>',
            ],
            [
                'class' => \yii\grid\ActionColumn::class,
                'header' => '<span class="visually-hidden">Actions</span>',
                'template' => '{view} {update} {delete}',
                'contentOptions' => ['class' => 'text-end text-nowrap dms-col-actions'],
                'buttons' => [
                    'view' => static fn ($url, $model) => Html::a('View', $url, [
                        'class' => 'btn btn-sm btn-light',
                        'title' => 'View vehicle ' . $model->plate_number,
                    ]),
                    'update' => static fn ($url, $model) => Yii::$app->user->can('vehicles.manage')
                        ? Html::a('<i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Edit</span>', $url, [
                            'class' => 'btn btn-sm btn-outline-secondary dms-btn-icon',
                            'title' => 'Edit vehicle',
                        ])
                        : '',
                    'delete' => static fn ($url, $model) => Yii::$app->user->can('vehicles.manage')
                        ? Html::a('<i class="bi bi-trash3" aria-hidden="true"></i><span class="visually-hidden">Delete</span>', $url, [
                            'class' => 'btn btn-sm btn-outline-danger dms-btn-icon',
                            'title' => 'Delete vehicle',
                            'data-confirm' => 'Delete this vehicle?',
                            'data-method' => 'post',
                        ])
                        : '',
                ],
            ],
        ],
        'pager' => ['class' => \yii\bootstrap5\LinkPager::class],
    ]) ?>
</div>
