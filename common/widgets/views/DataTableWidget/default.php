<?php

declare(strict_types=1);

/**
 * @var common\widgets\DataTableWidget $this
 * @var \yii\data\ActiveDataProvider   $dataProvider
 * @var array                          $columns
 * @var string|null                    $tableId
 * @var string|null                    $toolbarId
 * @var string                         $searchPlaceholder
 * @var string                         $emptyMessage
 * @var string|null                    $emptyHint
 * @var array|null                     $emptyAction
 * @var string                         $emptyIcon
 * @var array                          $tableOptions
 * @var array                          $wrapperOptions
 * @var bool                           $pager
 */

use common\widgets\EmptyStateWidget;
use yii\grid\GridView;
use yii\helpers\Html;

$totalCount = $dataProvider->getTotalCount();
$wrapperClasses = trim('data-table-widget kd-panel mb-4 ' . ($wrapperOptions['class'] ?? ''));
$wrapperOptions['class'] = $wrapperClasses;

$tableClasses = trim('table table-hover align-middle kd-table ' . ($tableOptions['class'] ?? ''));
$tableOptions['class'] = $tableClasses;

if ($tableId !== null) {
    $tableOptions['id'] = $tableId;
}

// GridView options: keep the default pager but let the view override via $pager.
$gridOptions = [
    'dataProvider' => $dataProvider,
    'columns' => $columns,
    'tableOptions' => $tableOptions,
    'layout' => '{items}' . ($pager ? "\n<div class=\"mt-3 text-end\">{pager}</div>" : ''),
    'showHeader' => true,
    'showOnEmpty' => false,
    'emptyText' => false,
];

if ($pager) {
    $gridOptions['pager'] = [
        'class' => 'yii\widgets\LinkPager',
        'options' => ['class' => 'pagination'],
        'linkContainerOptions' => ['class' => 'page-item'],
        'linkOptions' => ['class' => 'page-link'],
        'disabledListItemSubTagOptions' => ['class' => 'text-muted'],
    ];
}

echo Html::tag('div',
    // Toolbar: search + filters.
    '<div class="kd-panel-header d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 p-3 border-bottom">'
    . ($toolbarId !== null ? '<div id="' . Html::encode($toolbarId) . '" class="d-none"></div>' : '')
    . '<div class="input-group input-group-sm" style="max-width: 260px;">'
    . '<span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>'
    . Html::input('text', 'data-table-search', null, [
        'class' => 'form-control border-start-0',
        'placeholder' => Html::encode(Yii::t('app', $searchPlaceholder)),
        'aria-label' => Yii::t('app', $searchPlaceholder),
    ])
    . '<button type="button" class="btn btn-outline-secondary border-start-0" title="' . Html::encode(Yii::t('app', 'Clear')) . '">'
    . '<i class="bi bi-x-circle text-muted"></i>'
    . '</button>'
    . '</div>'
    . '</div>'

    // Body: GridView or empty state.
    . ($totalCount > 0
        ? GridView::widget($gridOptions)
        : EmptyStateWidget::widget([
            'icon' => $emptyIcon,
            'message' => Yii::t('app', $emptyMessage),
            'hint' => $emptyHint !== null ? Yii::t('app', $emptyHint) : null,
            'action' => $emptyAction,
        ])),
    $wrapperOptions);
