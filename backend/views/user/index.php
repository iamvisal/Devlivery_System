<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $search */

use common\enums\UserStatus;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = 'User Management';

$badge = static fn (int $status): string => match ($status) {
    UserStatus::ACTIVE => 'success',
    UserStatus::INACTIVE => 'secondary',
    UserStatus::BLOCKED => 'danger',
    default => 'secondary',
};

$canManage = Yii::$app->user->can('users.manage');
$fmt = Yii::$app->formatter;
$totalCount = $dataProvider->getTotalCount();
$activeFilters = count(array_filter(
    [$search['q'] ?? '', $search['status'] ?? '', $search['role'] ?? ''],
    static fn($v): bool => $v !== '' && $v !== null
));
?>

<div class="card dms-panel">

    <div class="dms-panel-head">
        <h2 class="dms-panel-title">
            All users
            <span class="dms-panel-count"><?= $fmt->asInteger($totalCount) ?></span>
        </h2>
        <?php if ($canManage): ?>
            <a class="btn btn-primary" href="<?= Url::to(['create']) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> New user</a>
        <?php endif; ?>
    </div>

    <div class="dms-filter-bar">
        <?php $form = ActiveForm::begin(['method' => 'get', 'action' => ['index'], 'options' => ['data-auto-submit' => true]]); ?>
        <div class="dms-filter-grid dms-filter-grid--three">
            <div>
                <label class="form-label" for="users-q">Search</label>
                <div class="dms-input-icon">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <?= Html::textInput('q', $search['q'] ?? '', ['class' => 'form-control', 'placeholder' => 'Username or email', 'id' => 'users-q']) ?>
                </div>
            </div>
            <div>
                <label class="form-label" for="users-status">Status</label>
                <?= Html::dropDownList('status', $search['status'] ?? '', UserStatus::labels(), ['class' => 'form-select', 'prompt' => 'All statuses', 'id' => 'users-status']) ?>
            </div>
            <div>
                <label class="form-label" for="users-role">Role</label>
                <?= Html::dropDownList('role', $search['role'] ?? '', \common\services\UserService::ASSIGNABLE_ROLES, ['class' => 'form-select', 'prompt' => 'All roles', 'id' => 'users-role']) ?>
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
        'tableOptions' => ['class' => 'table table-hover dms-table dms-list-table', 'style' => 'min-width:900px'],
        'layout' => "<div class=\"table-responsive\">{items}</div>\n<div class=\"dms-grid-footer\">{summary}{pager}</div>",
        'summaryOptions' => ['class' => 'dms-muted-text'],
        'emptyText' => '<div class="dms-empty"><i class="bi bi-people" aria-hidden="true"></i>'
            . ($activeFilters > 0 ? 'No users match these filters.' : 'No users yet.')
            . '</div>',
        'columns' => [
            ['attribute' => 'id', 'headerOptions' => ['style' => 'width:70px'], 'contentOptions' => ['class' => 'dms-muted-text dms-num']],
            [
                'attribute' => 'username',
                'label' => 'User',
                'format' => 'raw',
                'value' => static function ($model): string {
                    $display = $model->profile?->full_name ?: $model->username;
                    return '<div class="dms-person">'
                        . '<span class="dms-person-avatar">' . Html::encode(mb_strtoupper(mb_substr((string) $display, 0, 1))) . '</span>'
                        . '<div class="min-w-0">'
                        . Html::a(Html::encode($model->username), ['view', 'id' => $model->id], ['class' => 'dms-order-link'])
                        . '<div class="dms-meta">' . Html::encode($model->profile?->full_name ?? '') . '</div>'
                        . '</div></div>';
                },
            ],
            [
                'attribute' => 'email',
                'contentOptions' => ['class' => 'text-break'],
            ],
            [
                'label' => 'Roles',
                'format' => 'raw',
                'value' => static function ($model): string {
                    $roles = $model->getRoleNames();
                    return $roles === [] ? '<span class="dms-muted-text">No role</span>' : implode(' ', array_map(
                        static fn ($role) => '<span class="badge text-bg-dark">' . Html::encode($role) . '</span>',
                        $roles,
                    ));
                },
            ],
            [
                'attribute' => 'status',
                'format' => 'raw',
                'value' => static fn ($model) => '<span class="badge text-bg-' . $badge((int) $model->status) . '">' . Html::encode(UserStatus::label((int) $model->status)) . '</span>',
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
                'template' => '{view} {update} {delete}',
                'contentOptions' => ['class' => 'text-end text-nowrap dms-col-actions'],
                'buttons' => [
                    'view' => static fn ($url, $model) => Html::a('View', $url, [
                        'class' => 'btn btn-sm btn-light',
                        'title' => 'View user ' . $model->username,
                    ]),
                    'update' => static fn ($url, $model) => Yii::$app->user->can('users.manage')
                        ? Html::a('<i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Edit</span>', $url, ['class' => 'btn btn-sm btn-outline-secondary dms-btn-icon', 'title' => 'Edit'])
                        : '',
                    'delete' => static fn ($url, $model) => Yii::$app->user->can('users.manage') && (int) $model->id !== (int) Yii::$app->user->id
                        ? Html::a('<i class="bi bi-trash3" aria-hidden="true"></i><span class="visually-hidden">Delete</span>', $url, [
                            'class' => 'btn btn-sm btn-outline-danger dms-btn-icon',
                            'title' => 'Delete',
                            'data-confirm' => 'Delete this user?',
                            'data-method' => 'post',
                        ])
                        : '',
                ],
            ],
        ],
        'pager' => ['class' => \yii\bootstrap5\LinkPager::class],
    ]) ?>
</div>