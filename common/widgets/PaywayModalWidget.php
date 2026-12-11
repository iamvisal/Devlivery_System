<?php

declare(strict_types=1);

namespace common\widgets;

/**
 * PaywayModalWidget — reusable Bakong KHQR / ABA PayWay payment modal.
 *
 * Renders a Bootstrap 5 modal with the payment amount (USD/KHR), a QR
 * placeholder (a real KHQR payload can be supplied via $qrHtml), the order
 * code, and a confirm button wired to a JS callback
 * (`kampu.confirmDigitalPayment()` by default). All labels are wrapped in
 * `Yii::t('app', ...)`.
 *
 * @property string      $id          Modal id (default 'paymentModal')
 * @property string      $prefix      Prefix for inner element ids (default 'payModal'),
 *                                     producing {prefix}Header/{prefix}Title/{prefix}Amount/{prefix}OrderCode
 * @property string      $amountUsd   Amount in USD
 * @property string      $amountKhr   Amount in KHR (alternate display)
 * @property string      $orderCode   Order / delivery code shown in the modal
 * @property string      $confirmLabel Confirm button label (translated)
 * @property string      $confirmJs   JS expression called on confirm
 * @property string|null $qrHtml      Pre-rendered QR SVG/HTML (optional)
 * @property array       $htmlOptions Extra attributes for the modal wrapper
 */
class PaywayModalWidget extends BaseWidget
{
    public string $id = 'paymentModal';
    public string $prefix = 'payModal';
    public string $amountUsd = '$0.00';
    public string $amountKhr = '0 ៛';
    public string $orderCode = 'KMP-2026-XXXX';
    public string $confirmLabel = 'Simulate Payment Paid';
    public string $confirmJs = 'kampu.confirmDigitalPayment()';
    public ?string $qrHtml = null;
    public array $htmlOptions = [];

    public function run(): string
    {
        return $this->renderWidgetView('default', [
            'id' => $this->id,
            'prefix' => $this->prefix,
            'amountUsd' => $this->amountUsd,
            'amountKhr' => $this->amountKhr,
            'orderCode' => $this->orderCode,
            'confirmLabel' => $this->confirmLabel,
            'confirmJs' => $this->confirmJs,
            'qrHtml' => $this->qrHtml,
            'htmlOptions' => $this->htmlOptions,
        ]);
    }

    /**
     * Placeholder KHQR-style SVG used when no real QR payload is supplied.
     */
    public static function defaultQr(): string
    {
        return '<div class="d-inline-block p-3 border rounded-3 bg-white mb-3">'
            . '<svg width="160" height="160" viewBox="0 0 160 160" aria-label="KHQR Code">'
            . '<rect width="160" height="160" fill="#FFFFFF"/>'
            . '<g fill="#0F172A">'
            . '<rect x="10" y="10" width="38" height="38" rx="4"/>'
            . '<rect x="16" y="16" width="26" height="26" fill="#FFFFFF"/>'
            . '<rect x="22" y="22" width="14" height="14"/>'
            . '<rect x="112" y="10" width="38" height="38" rx="4"/>'
            . '<rect x="118" y="16" width="26" height="26" fill="#FFFFFF"/>'
            . '<rect x="124" y="22" width="14" height="14"/>'
            . '<rect x="10" y="112" width="38" height="38" rx="4"/>'
            . '<rect x="16" y="118" width="26" height="26" fill="#FFFFFF"/>'
            . '<rect x="22" y="124" width="14" height="14"/>'
            . '<rect x="58" y="12" width="10" height="10"/><rect x="76" y="12" width="10" height="10"/><rect x="94" y="22" width="10" height="10"/>'
            . '<rect x="58" y="34" width="10" height="10"/><rect x="84" y="34" width="10" height="10"/>'
            . '<rect x="12" y="58" width="10" height="10"/><rect x="34" y="68" width="10" height="10"/><rect x="58" y="58" width="10" height="10"/>'
            . '<rect x="112" y="58" width="10" height="10"/><rect x="136" y="68" width="10" height="10"/>'
            . '<rect x="12" y="88" width="10" height="10"/><rect x="34" y="88" width="10" height="10"/><rect x="112" y="88" width="10" height="10"/>'
            . '<rect x="136" y="96" width="10" height="10"/><rect x="58" y="114" width="10" height="10"/><rect x="84" y="114" width="10" height="10"/>'
            . '<rect x="112" y="114" width="14" height="14"/><rect x="134" y="134" width="14" height="14"/><rect x="68" y="136" width="14" height="14"/>'
            . '</g>'
            . '<circle cx="80" cy="80" r="16" fill="#DC2626"/>'
            . '<text x="80" y="85" text-anchor="middle" fill="#FFFFFF" font-size="13" font-weight="700" font-family="Plus Jakarta Sans">$</text>'
            . '</svg>'
            . '</div>';
    }
}
