<?php

declare(strict_types=1);

/**
 * @var common\widgets\EmptyStateWidget $this
 * @var string|null $icon
 * @var string $message
 * @var string|null $hint
 * @var array|null $action
 * @var string|null $class
 */

use yii\helpers\Html;

$iconHtml = $icon !== null
    ? '<i class="bi ' . Html::encode($icon) . ' fs-1 kd-empty-icon"></i>'
    : '';

$actionHtml = '';
if (!empty($action['label'])) {
    $opts = $action['options'] ?? [];
    $opts['class'] = trim('btn kd-btn-teal ' . ($opts['class'] ?? ''));
    $actionHtml = Html::a(Html::encode($action['label']), $action['url'] ?? '#', $opts);
}

$options = ['class' => trim('kd-empty ' . ($class ?? ''))];

echo Html::tag('div', $iconHtml
    . '<div class="kd-empty-message">' . Html::encode($message) . '</div>'
    . ($hint !== null ? '<div class="kd-empty-hint">' . Html::encode($hint) . '</div>' : '')
    . ($actionHtml !== '' ? '<div class="mt-2">' . $actionHtml . '</div>' : ''), $options);
