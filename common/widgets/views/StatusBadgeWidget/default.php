<?php

declare(strict_types=1);

/**
 * @var common\widgets\StatusBadgeWidget $this
 * @var array $meta          ['class' => 'kd-status-x', 'icon' => 'bi-y', 'label' => '...']
 * @var bool  $dot
 * @var string|null $size
 * @var string|null $label
 * @var array $htmlOptions
 */

use yii\helpers\Html;

$options = ['class' => 'kd-status ' . ($meta['class'] ?? '') . ($size === 'sm' ? ' kd-status--sm' : '')];
$options = array_merge($options, $htmlOptions);
// Always keep the base classes even when callers override 'class'.
$options['class'] = trim('kd-status ' . ($meta['class'] ?? '') . ($size === 'sm' ? ' kd-status--sm' : '') . ' ' . ($htmlOptions['class'] ?? ''));

$parts = [];
if ($dot) {
    $parts[] = '<span class="kd-status-dot"></span>';
}
$parts[] = Html::encode($label ?? $meta['label']);

echo Html::tag('span', implode('', $parts), $options);
