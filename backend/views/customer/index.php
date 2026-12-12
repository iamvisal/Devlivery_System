<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $search */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = 'Customers';

$canManage = Yii::$app->user->can('customers.manage');
$totalCount = $dataProvider->getTotalCount();
$q = trim((string) ($search['q'] ?? ''));
$activeFilters = $q !== '' ? 1 : 0;
$fmt = Yii::$app->formatter;
?>

<div class="card dms-panel">

    <!-- Panel header -->
    <div class="dms-panel-head">
        <h2 class="dms-panel-title">
            All customers
            <span class="dms-panel-count"><?= $fmt->asInteger($totalCount) ?></span>
        </h2>
        <?php if ($canManage): ?>
            <a class="btn btn-primary" href="<?= Url::to(['create']) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> New customer</a>
        <?php endif; ?>
    </div>

    <!-- Filters -->
    <div class="dms-filter-bar">
        <?php $form = ActiveForm::begin(['method' => 'get', 'action' => ['index']]); ?>
        <div class="dms-filter-grid dms-filter-grid--customer">
            <div>
                <label class="form-label" for="customers-q">Search</label>
                <div class="dms-input-icon">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <?= Html::textInput('q', $q, ['class' => 'form-control', 'placeholder' => 'Code, name, phone or email', 'id' => 'customers-q']) ?>
                </div>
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

    <!-- Table -->
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'options' => ['class' => 'dms-grid'],
        'tableOptions' => ['class' => 'table table-hover dms-table dms-list-table', 'style' => 'min-width:1040px'],
        'layout' => "<div class=\"table-responsive\">{items}</div>\n<div class=\"dms-grid-footer\">{summary}{pager}</div>",
        'summaryOptions' => ['class' => 'dms-muted-text'],
        'emptyText' => '<div class="dms-empty"><i class="bi bi-people" aria-hidden="true"></i>'
            . ($activeFilters > 0 ? 'No customers match this search.' : 'No customers yet.')
            . '</div>',
        'emptyTextOptions' => ['class' => 'dms-grid-empty'],
        'columns' => [
            [
                'attribute' => 'customer_name',
                'label' => 'Customer',
                'format' => 'raw',
                'value' => static fn ($model) => Html::a(Html::encode($model->customer_name), ['view', 'id' => $model->id], ['class' => 'dms-order-link']),
            ],
            [
                'attribute' => 'customer_code',
                'label' => 'Code',
                'format' => 'raw',
                'value' => static fn ($model) => $model->customer_code !== ''
                    ? '<span class="copy-value">' . Html::encode($model->customer_code) . '</span>'
                    : '<span class="dms-muted-text">—</span>',
                'contentOptions' => ['class' => 'text-nowrap'],
            ],
            [
                'attribute' => 'phone',
                'format' => 'raw',
                'value' => static fn ($model) => $model->phone
                    ? Html::encode($model->phone)
                    : '<span class="dms-muted-text">—</span>',
                'contentOptions' => ['class' => 'text-nowrap'],
            ],
            [
                'attribute' => 'email',
                'format' => 'raw',
                'value' => static fn ($model) => $model->email
                    ? '<span class="dms-muted-text">' . Html::encode($model->email) . '</span>'
                    : '<span class="dms-muted-text">—</span>',
                'contentOptions' => ['class' => 'text-break'],
            ],
            [
                'label' => 'Address',
                'format' => 'raw',
                'value' => static function ($model): string {
                    $address = $model->getDefaultAddress();
                    if ($address === null || trim((string) $address->address) === '') {
                        return '<span class="dms-muted-text">—</span>';
                    }
                    return '<span class="dms-muted-text">' . Html::encode($address->address) . '</span>';
                },
            ],
            [
                'attribute' => 'created_at',
                'label' => 'Created',
                'format' => 'raw',
                'value' => static fn ($model) => Html::encode($fmt->asDate($model->created_at))
                    . '<div class="dms-meta">' . Html::encode($fmt->asTime($model->created_at, 'short')) . '</div>',
                'contentOptions' => ['class' => 'text-nowrap'],
            ],
            [
                'class' => \yii\grid\ActionColumn::class,
                'header' => '<span class="visually-hidden">Actions</span>',
                'template' => '{view} {update} {delete}',
                'headerOptions' => ['class' => 'text-end'],
                'contentOptions' => ['class' => 'text-end text-nowrap dms-col-actions'],
                'buttons' => [
                    'view' => static fn ($url, $model) => Html::a('View', $url, [
                        'class' => 'btn btn-sm btn-light',
                        'title' => 'View customer ' . $model->customer_name,
                    ]),
                    'update' => static fn ($url, $model) => Yii::$app->user->can('customers.manage')
                        ? Html::a('<i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Edit</span>', $url, [
                            'class' => 'btn btn-sm btn-outline-secondary dms-btn-icon',
                            'title' => 'Edit customer ' . $model->customer_name,
                        ])
                        : '',
                    'delete' => static fn ($url, $model) => Yii::$app->user->can('customers.manage')
                        ? Html::a('<i class="bi bi-trash3" aria-hidden="true"></i><span class="visually-hidden">Delete</span>', $url, [
                            'class' => 'btn btn-sm btn-outline-danger dms-btn-icon',
                            'title' => 'Delete customer ' . $model->customer_name,
                            'data-confirm' => 'Delete this customer?',
                            'data-method' => 'post',
                        ])
                        : '',
                ],
            ],
        ],
        'pager' => ['class' => \yii\bootstrap5\LinkPager::class],
    ]) ?>
</div>
