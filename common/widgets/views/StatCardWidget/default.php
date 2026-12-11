<?php

declare(strict_types=1);

/**
 * @var common\widgets\StatCardWidget $this
 * @var string|null $icon
 * @var string $label
 * @var string $value
 * @var string|null $sub
 * @var string|null $trend 'up'|'down'|null
 * @var string|null $tone
 * @var array $htmlOptions
 */

use yii\helpers\Html;

$tone = $tone ?? 'teal';
$iconClass = $tone === 'teal' ? 'kd-stat-icon' : 'kd-stat-icon tone-' . $tone;
$iconHtml = $icon !== null
    ? '<span class="' . $iconClass . '"><i class="bi ' . Html::encode($icon) . '"></i></span>'
    : '';

$trendHtml = '';
if ($trend !== null) {
    $up = $trend === 'up';
    $trendHtml = '<span class="kd-stat-trend ' . ($up ? 'kd-stat-trend-up' : 'kd-stat-trend-down') . '">'
        . ($up ? '▲ ' : '▼ ') . Html::encode($up ? Yii::t('app', 'up') : Yii::t('app', 'down')) . '</span>';
}

$options = array_merge(['class' => 'kd-stat-card'], $htmlOptions);
// Keep the base class even when callers override 'class'.
$options['class'] = trim('kd-stat-card ' . ($htmlOptions['class'] ?? ''));

echo Html::tag('div', $iconHtml
    . '<div class="d-flex flex-column gap-1 flex-grow-1">'
    . '<div class="kd-stat-label">' . Html::encode($label) . '</div>'
    . '<div class="kd-stat-value">' . $value . '</div>'
    . ($sub !== null ? '<div class="kd-stat-sub">' . Html::encode($sub) . '</div>' : '')
    . '</div>'
    . $trendHtml, $options);
