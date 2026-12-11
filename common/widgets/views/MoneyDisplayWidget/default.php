<?php

declare(strict_types=1);

/**
 * @var common\widgets\MoneyDisplayWidget $this
 * @var string $usdText
 * @var string $khrText
 * @var bool   $compact
 */

use yii\helpers\Html;

$class = 'kd-money' . ($compact ? ' kd-money--compact' : '') . ' ' . (($htmlOptions['class'] ?? '') !== '' ? $htmlOptions['class'] : '');
unset($htmlOptions['class']);
$rootOptions = array_merge(['class' => trim($class), 'data-usd' => $usdText, 'data-khr' => $khrText], $htmlOptions);

echo Html::tag('span',
    '<span class="kd-money-base">' . Html::encode($usdText) . '</span>'
    . '<span class="kd-money-alt">' . Html::encode($khrText) . '</span>',
    $rootOptions
);
