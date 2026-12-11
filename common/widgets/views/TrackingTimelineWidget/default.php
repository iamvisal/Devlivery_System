<?php

declare(strict_types=1);

/**
 * @var common\widgets\TrackingTimelineWidget $this
 * @var string $title
 * @var array  $items  list of ['phase' => ..., 'icon' => ..., 'label' => ..., 'at' => ...]
 */

use yii\helpers\Html;

$li = '';
foreach ($items as $item) {
    $at = $item['at'] ?? '';
    $li .= '<li class="kd-timeline-step ' . $item['phase'] . '">'
        . '<div class="kd-timeline-marker"><i class="bi ' . $item['icon'] . '"></i></div>'
        . '<div>'
        . '<div class="kd-timeline-title">' . Html::encode($item['label']) . '</div>'
        . ($at !== '' ? '<div class="kd-timeline-meta">' . $at . '</div>' : '')
        . '</div>'
        . '</li>';
}

echo Html::tag('div', Html::tag('h6', Html::encode($title), ['class' => 'kd-timeline-title mb-3 fw-bold'])
    . Html::tag('ul', $li, ['class' => 'kd-timeline']), [
    'class' => 'kd-timeline-wrapper mb-4',
]);
