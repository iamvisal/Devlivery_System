<?php

declare(strict_types=1);

namespace common\widgets;

use Yii;
use yii\data\ActiveDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;

/**
 * DataTableWidget — reusable responsive table wrapper built around Yii2
 * GridView / ActiveDataProvider, featuring a consistent search/filter toolbar,
 * sortable headers, mobile horizontal scroll / card-friendly layout, pagination
 * footer, and automatic EmptyStateWidget fallback when empty.
 *
 * All visible labels are wrapped in `Yii::t('app', ...)`.
 *
 * Usage:
 *   echo DataTableWidget::widget([
 *       'dataProvider' => $dataProvider,
 *       'columns' => [
 *           ['attribute' => 'order_number', 'label' => Yii::t('app', 'Order')],
 *           ['attribute' => 'status', 'format' => 'html', 'value' => fn($m) => StatusBadgeWidget::widget(['status' => $m->status])],
 *           ['attribute' => 'total_amount', 'format' => 'html', 'value' => fn($m) => MoneyDisplayWidget::widget(['amount' => $m->total_amount])],
 *       ],
 *       'emptyMessage' => Yii::t('app', 'No records found.'),
 *       'searchPlaceholder' => Yii::t('app', 'Search …'),
 *   ]);
 *
 * @property ActiveDataProvider $dataProvider Data to render
 * @property array              $columns      GridView column definitions
 * @property string|null        $tableId      HTML id for the table wrapper
 * @property string|null        $toolbarId    HTML id for the toolbar
 * @property string             $searchPlaceholder Translated search placeholder
 * @property string             $emptyMessage   Translated empty-state message
 * @property string|null        $emptyHint      Translated empty-state hint
 * @property array|null         $emptyAction    EmptyStateWidget action ['label'=>..,'url'=>..]
 * @property string             $emptyIcon      Bootstrap icon class for empty state
 * @property array              $tableOptions   Extra <table> attributes
 * @property array              $wrapperOptions Extra outer <div> attributes
 * @property bool               $pager          Show pagination footer (default true)
 */
class DataTableWidget extends BaseWidget
{
    public ActiveDataProvider $dataProvider;
    public array $columns = [];
    public ?string $tableId = null;
    public ?string $toolbarId = null;
    public string $searchPlaceholder = 'Search …';
    public string $emptyMessage = 'No records found.';
    public ?string $emptyHint = null;
    public ?array $emptyAction = null;
    public string $emptyIcon = 'bi-inbox';
    public array $tableOptions = [];
    public array $wrapperOptions = [];
    public bool $pager = true;

    public function run(): string
    {
        return $this->renderWidgetView('default', [
            'dataProvider' => $this->dataProvider,
            'columns' => $this->columns,
            'tableId' => $this->tableId,
            'toolbarId' => $this->toolbarId,
            'searchPlaceholder' => $this->searchPlaceholder,
            'emptyMessage' => $this->emptyMessage,
            'emptyHint' => $this->emptyHint,
            'emptyAction' => $this->emptyAction,
            'emptyIcon' => $this->emptyIcon,
            'tableOptions' => $this->tableOptions,
            'wrapperOptions' => $this->wrapperOptions,
            'pager' => $this->pager,
        ]);
    }
}
