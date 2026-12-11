<?php

declare(strict_types=1);

/**
 * @var common\widgets\PaywayModalWidget $this
 * @var string $id
 * @var string $prefix
 * @var string $amountUsd
 * @var string $amountKhr
 * @var string $orderCode
 * @var string $confirmLabel
 * @var string $confirmJs
 * @var string|null $qrHtml
 * @var array $htmlOptions
 */

use yii\helpers\Html;

$options = ['class' => 'modal fade', 'id' => $id, 'tabindex' => '-1', 'aria-hidden' => 'true'];
$options = array_merge($options, $htmlOptions);
$qr = $qrHtml !== null ? $qrHtml : \common\widgets\PaywayModalWidget::defaultQr();

echo Html::tag('div',
    '<div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">'
    . '<div class="modal-content border-0 rounded-4 overflow-hidden shadow">'
    . '<div class="p-3 text-white d-flex align-items-center justify-content-between" id="' . Html::encode($prefix . 'Header') . '" style="background: var(--kd-red);">'
    . '<div class="fw-bold d-flex align-items-center gap-2">'
    . '<i class="bi bi-qr-code"></i>'
    . '<span id="' . Html::encode($prefix . 'Title') . '" data-i18n="pay_bakong_khqr">' . Html::encode(Yii::t('app', 'Bakong KHQR Payment')) . '</span>'
    . '</div>'
    . '<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="' . Html::encode(Yii::t('app', 'Close')) . '"></button>'
    . '</div>'
    . '<div class="modal-body text-center p-4">'
    . '<div class="small text-muted mb-1">KampuDelivery Co., Ltd.</div>'
    . '<div class="fs-3 fw-bold font-mono mb-3" id="' . Html::encode($prefix . 'Amount') . '">' . Html::encode($amountUsd) . '</div>'
    . $qr
    . '<div class="small text-muted mb-3">'
    . Html::encode(Yii::t('app', 'Scan with ABA Mobile, Acleda, or any Bakong app.'))
    . '<br><span class="font-mono" id="' . Html::encode($prefix . 'OrderCode') . '">' . Html::encode($orderCode) . '</span>'
    . '</div>'
    . '<button type="button" class="btn kd-btn-teal w-100 py-2" onclick="' . Html::encode($confirmJs) . '">'
    . '<i class="bi bi-check-circle me-1"></i>'
    . '<span data-i18n="btn_simulate_paid">' . Html::encode($confirmLabel) . '</span>'
    . '</button>'
    . '</div>'
    . '</div>'
    . '</div>', $options);
