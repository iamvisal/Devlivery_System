<?php

declare(strict_types=1);

namespace common\widgets;

use yii\helpers\Html;

/**
 * StatCardWidget — reusable KPI / metric card (icon, label, value,
 * optional subtitle / trend) for dashboards.
 *
 * @property string|null $icon      Bootstrap icon class (e.g. 'bi-truck')
 * @property string      $label     Card label (translated)
 * @property string      $value     Big metric value (raw string, already formatted)
 * @property string|null $sub       Optional subtitle line
 * @property string|null $trend     'up' | 'down' | null — trend indicator
 * @property string|null $tone      Icon tone class: 'amber'|'green'|'red'|'cobalt'|'navy' (default teal)
 * @property array       $htmlOptions  Extra HTML attributes for the card wrapper
 */
class StatCardWidget extends BaseWidget
{
    public ?string $icon = null;
    public string $label = '';
    public string $value = '';
    public ?string $sub = null;
    public ?string $trend = null; // 'up' | 'down' | null
    public ?string $tone = null;
    public array $htmlOptions = [];

    public function run(): string
    {
        return $this->renderWidgetView('default', [
            'icon' => $this->icon,
            'label' => $this->label,
            'value' => $this->value,
            'sub' => $this->sub,
            'trend' => $this->trend,
            'tone' => $this->tone,
            'htmlOptions' => $this->htmlOptions,
        ]);
    }
}
