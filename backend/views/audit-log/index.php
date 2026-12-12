<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $search */
/** @var array $userOptions */
/** @var array $entityTypes */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = 'Audit Logs';

$fmt = Yii::$app->formatter;
$totalCount = $dataProvider->getTotalCount();
$activeFilters = count(array_filter(
    [$search['action'] ?? '', $search['entity_type'] ?? '', $search['user_id'] ?? '', $search['date_from'] ?? '', $search['date_to'] ?? ''],
    static fn($v): bool => $v !== '' && $v !== null
));
?>

<div class="card dms-panel">

    <div class="dms-panel-head">
        <h2 class="dms-panel-title">
            Audit trail
            <span class="dms-panel-count"><?= $fmt->asInteger($totalCount) ?></span>
        </h2>
    </div>

    <div class="dms-filter-bar">
        <?php $form = ActiveForm::begin(['method' => 'get', 'action' => ['index']]); ?>
        <div class="dms-filter-grid">
            <div class="dms-filter-search">
                <label class="form-label" for="audit-action">Action</label>
                <div class="dms-input-icon">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <?= Html::textInput('action', $search['action'] ?? '', ['class' => 'form-control', 'placeholder' => 'e.g. order.status', 'id' => 'audit-action']) ?>
                </div>
            </div>
            <div>
                <label class="form-label" for="audit-entity">Entity</label>
                <?= Html::dropDownList('entity_type', $search['entity_type'] ?? '', $entityTypes, ['class' => 'form-select', 'prompt' => 'All entities', 'id' => 'audit-entity']) ?>
            </div>
            <div>
                <label class="form-label" for="audit-user">User</label>
                <?= Html::dropDownList('user_id', $search['user_id'] ?? '', $userOptions, ['class' => 'form-select', 'prompt' => 'All users', 'id' => 'audit-user']) ?>
            </div>
            <div>
                <label class="form-label" for="audit-from">From</label>
                <?= Html::input('date', 'date_from', $search['date_from'] ?? '', ['class' => 'form-control', 'id' => 'audit-from']) ?>
            </div>
            <div>
                <label class="form-label" for="audit-to">To</label>
                <?= Html::input('date', 'date_to', $search['date_to'] ?? '', ['class' => 'form-control', 'id' => 'audit-to']) ?>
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
        'tableOptions' => ['class' => 'table table-hover dms-table dms-list-table', 'style' => 'min-width:860px'],
        'layout' => "<div class=\"table-responsive\">{items}</div>\n<div class=\"dms-grid-footer\">{summary}{pager}</div>",
        'summaryOptions' => ['class' => 'dms-muted-text'],
        'emptyText' => '<div class="dms-empty"><i class="bi bi-journal-text" aria-hidden="true"></i>'
            . ($activeFilters > 0 ? 'No log entries match these filters.' : 'No log entries yet.')
            . '</div>',
        'columns' => [
            ['attribute' => 'id', 'headerOptions' => ['style' => 'width:70px;'], 'contentOptions' => ['class' => 'dms-muted-text dms-num']],
            [
                'attribute' => 'action',
                'format' => 'raw',
                'value' => static fn ($model) => '<span class="dms-code">' . Html::encode($model->action) . '</span>',
            ],
            [
                'attribute' => 'entity_type',
                'label' => 'Entity',
                'format' => 'raw',
                'value' => static fn ($model) => Html::encode((string) $model->entity_type)
                    . ($model->entity_id ? ' <span class="dms-muted-text">#' . Html::encode((string) $model->entity_id) . '</span>' : ''),
            ],
            [
                'attribute' => 'user_id',
                'label' => 'User',
                'format' => 'raw',
                'value' => static function ($model): string {
                    $name = $model->user?->getDisplayName();
                    if ($name === null) {
                        return '<span class="dms-muted-text">System</span>';
                    }
                    return '<span class="dms-person"><span class="dms-person-avatar">' . Html::encode(mb_strtoupper(mb_substr((string) $name, 0, 1))) . '</span><span class="dms-person-name">' . Html::encode($name) . '</span></span>';
                },
            ],
            [
                'attribute' => 'ip_address',
                'label' => 'IP address',
                'format' => 'raw',
                'value' => static fn ($model) => $model->ip_address
                    ? '<span class="copy-value">' . Html::encode($model->ip_address) . '</span>'
                    : '<span class="dms-muted-text">—</span>',
            ],
            [
                'attribute' => 'created_at',
                'label' => 'When',
                'format' => 'raw',
                'value' => static fn ($model) => Html::encode(Yii::$app->formatter->asDate($model->created_at))
                    . '<div class="dms-meta">' . Html::encode(Yii::$app->formatter->asTime($model->created_at, 'medium')) . '</div>',
                'contentOptions' => ['class' => 'text-nowrap'],
            ],
            [
                'class' => \yii\grid\ActionColumn::class,
                'header' => '<span class="visually-hidden">Actions</span>',
                'template' => '{view}',
                'contentOptions' => ['class' => 'text-end text-nowrap'],
                'buttons' => [
                    'view' => static fn ($url, $model) => Html::a('Details', $url, [
                        'class' => 'btn btn-sm btn-light',
                        'title' => 'View audit entry #' . (int) $model->id,
                    ]),
                ],
            ],
        ],
        'pager' => ['class' => \yii\bootstrap5\LinkPager::class],
    ]) ?>
</div>