<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Order $model */
/** @var common\models\OrderAddress $orderAddress */
/** @var common\models\OrderItem $orderItem */
/** @var common\models\Customer[] $customers */

use backend\assets\AppAsset;
use common\models\Order;
use common\models\OrderAddress;
use common\models\OrderItem;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\helpers\Url;
use yii\web\View;
use yii\widgets\Pjax;

AppAsset::register($this);
$this->title = 'Create Order';
$this->params['breadcrumbs'][] = ['label' => 'Orders', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

// Absolute AJAX URLs (relative ones like 'order/zones-json' double the
// controller segment under the /admin mount: /admin/order/order/zones-json -> 404).
$this->registerJs(
    'window.KD_ORDER_AJAX = ' . \yii\helpers\Json::encode([
        'zones' => Url::toRoute(['order/zones-json']),
        'pricePreview' => Url::toRoute(['order/price-preview']),
    ]) . ';',
    View::POS_BEGIN
);

// Register the price-preview AJAX handler
$this->registerJs(<<<'JS'
(function () {
    const $form = $('#order-form');
    const $zoneSelect = $('#zone-select');
    const $distanceInput = $('#distance-km');
    const $weightInput = $('#weight-kg');
    const $currencyInput = $('#order-currency');
    const $preview = $('#price-preview');
    const $previewAmount = $('#preview-amount');
    const $previewBreakdown = $('#preview-breakdown');
    const $deliveryFeeInput = $('#order-delivery_fee');

    function updatePreview() {
        const zoneId = $zoneSelect.val();
        const distance = $distanceInput.val();
        const weight = $weightInput.val();
        const currency = $currencyInput.val();
        if (!zoneId) return;
        $.post(window.KD_ORDER_AJAX.pricePreview, { zone_id: zoneId, distance_km: distance, weight_kg: weight, currency: currency })
            .done(function (res) {
                if (res.success) {
                    $previewAmount.text(res.data.currency + ' ' + res.data.total.toFixed(2));
                    $deliveryFeeInput.val(res.data.total.toFixed(2));
                    let html = '<h6 class="text-muted small mb-2">Pricing Breakdown</h6>';
                    res.data.breakdown.forEach(function (b) {
                        html += '<div class="small d-flex justify-content-between mb-1"><span>' + b.label + '</span><span>' + b.amount.toFixed(2) + '</span></div>';
                    });
                    html += '<hr><div class="d-flex justify-content-between"><strong>Total</strong><strong>' + res.data.currency + ' ' + res.data.total.toFixed(2) + '</strong></div>';
                    $previewBreakdown.html(html);
                    $preview.removeClass('d-none');
                } else {
                    $preview.addClass('d-none');
                }
            });
    }

    $zoneSelect.on('change', updatePreview);
    $distanceInput.on('input', updatePreview);
    $weightInput.on('input', updatePreview);
    $currencyInput.on('change', updatePreview);
})();
JS
, View::POS_READY);
?>
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><?= Html::encode($this->title) ?></h5>
        <a href="<?= \yii\helpers\Url::to(['index']) ?>" class="btn btn-light btn-sm">Back to Orders</a>
    </div>
    <div class="card-body">
        <?php $form = ActiveForm::begin(['id' => 'order-form']); ?>

        <div class="row mb-3">
            <div class="col-md-4">
                <?= $form->field($model, 'customer_id')->dropDownList(
                    \yii\helpers\ArrayHelper::map($customers, 'id', 'name'),
                    ['prompt' => 'Select customer', 'id' => 'order-customer']
                ) ?>
            </div>
        </div>

        <!-- Pricing preview panel -->
        <div class="card bg-light mb-3">
            <div class="card-header">
                <h6 class="mb-0">Pricing Preview</h6>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Zone</label>
                        <select id="zone-select" class="form-select form-select-sm"></select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Distance (km)</label>
                        <input type="number" id="distance-km" class="form-control form-control-sm" step="any" min="0" placeholder="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Weight (kg)</label>
                        <input type="number" id="weight-kg" class="form-control form-control-sm" step="any" min="0" placeholder="0">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="button" id="refresh-zones" class="btn btn-outline-primary btn-sm w-100">Load Zones</button>
                    </div>
                </div>
                <div id="price-preview" class="d-none mt-2 p-2 border rounded bg-white">
                    <div id="preview-breakdown"></div>
                </div>
                <div id="preview-amount" class="fw-bold mt-2"></div>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-4"><?= $form->field($model, 'currency')->dropDownList(['USD' => 'USD', 'KHR' => 'KHR'], ['id' => 'order-currency']) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'delivery_fee')->textInput(['id' => 'order-delivery_fee', 'step' => 'any']) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'discount_amount')->textInput(['step' => 'any']) ?></div>
            <div class="col-md-4">
                <?= $form->field($model, 'payment_responsibility')->radioList(
                    [
                        Order::PAYMENT_RESPONSIBILITY_SENDER => 'Sender pays',
                        Order::PAYMENT_RESPONSIBILITY_RECIPIENT => 'Recipient pays (COD)',
                    ],
                    [
                        'item' => function($index, $label, $name, $checked, $value) {
                            return '<div class="form-check form-check-inline">'
                                . Html::radio($name, $checked, ['value' => $value, 'class' => 'form-check-input'])
                                . '<label class="form-check-label">' . $label . '</label>'
                                . '</div>';
                        },
                    ]
                ) ?>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-6"><?= $form->field($model, 'subtotal')->textInput(['step' => 'any']) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'total_amount')->textInput(['step' => 'any']) ?></div>
        </div>

        <div class="mb-3">
            <?= $form->field($model, 'notes')->textarea(['rows' => 2]) ?>
        </div>

        <!-- Addresses -->
        <div class="card mb-4">
            <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Pickup &amp; Delivery Addresses</h6>
                <button type="button" class="btn btn-light btn-sm" id="add-address">+ Add Address</button>
            </div>
            <div class="card-body" id="addresses-container">
                <div class="row g-3 mb-3 address-row">
                    <div class="col-md-3">
                        <label class="form-label">Type</label>
                        <select class="form-select address-type" name="OrderAddress[__new__][address_type]">
                            <option value="pickup">Pickup</option>
                            <option value="delivery">Delivery</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Recipient Name</label>
                        <input type="text" class="form-control" name="OrderAddress[__new__][recipient_name]" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Phone</label>
                        <input type="text" class="form-control" name="OrderAddress[__new__][phone]" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Address Text</label>
                        <input type="text" class="form-control" name="OrderAddress[__new__][address_text]" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-3"><label class="form-label">Province</label><input type="text" class="form-control" name="OrderAddress[__new__][province]"></div>
                        <div class="col-md-3"><label class="form-label">District</label><input type="text" class="form-control" name="OrderAddress[__new__][district]"></div>
                        <div class="col-md-3"><label class="form-label">Commune</label><input type="text" class="form-control" name="OrderAddress[__new__][commune]"></div>
                        <div class="col-md-3"><label class="form-label">Latitude</label><input type="text" class="form-control" name="OrderAddress[__new__][latitude]" step="any"></div>
                        <div class="col-md-3"><label class="form-label">Longitude</label><input type="text" class="form-control" name="OrderAddress[__new__][longitude]" step="any"></div>
                    </div>
                    <div class="col-12 mt-2">
                        <label class="form-label">Notes</label>
                        <input type="text" class="form-control" name="OrderAddress[__new__][notes]">
                    </div>
                    <hr>
                </div>
                <template id="address-template">
                    <div class="row g-3 mb-3 address-row">
                        <div class="col-md-3">
                            <label class="form-label">Type</label>
                            <select class="form-select address-type" name="OrderAddress[__INDEX__][address_type]">
                                <option value="pickup">Pickup</option>
                                <option value="delivery">Delivery</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Recipient Name</label>
                            <input type="text" class="form-control" name="OrderAddress[__INDEX__][recipient_name]" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" name="OrderAddress[__INDEX__][phone]" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address Text</label>
                            <input type="text" class="form-control" name="OrderAddress[__INDEX__][address_text]" required>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-3"><label class="form-label">Province</label><input type="text" class="form-control" name="OrderAddress[__INDEX__][province]"></div>
                            <div class="col-md-3"><label class="form-label">District</label><input type="text" class="form-control" name="OrderAddress[__INDEX__][district]"></div>
                            <div class="col-md-3"><label class="form-label">Commune</label><input type="text" class="form-control" name="OrderAddress[__INDEX__][commune]"></div>
                            <div class="col-md-3"><label class="form-label">Latitude</label><input type="text" class="form-control" name="OrderAddress[__INDEX__][latitude]" step="any"></div>
                            <div class="col-md-3"><label class="form-label">Longitude</label><input type="text" class="form-control" name="OrderAddress[__INDEX__][longitude]" step="any"></div>
                        </div>
                        <div class="col-12 mt-2">
                            <label class="form-label">Notes</label>
                            <input type="text" class="form-control" name="OrderAddress[__INDEX__][notes]">
                        </div>
                        <button type="button" class="btn btn-outline-danger btn-sm remove-row">Remove</button>
                        <hr>
                    </div>
                </template>
            </div>
        </div>

        <!-- Line Items -->
        <div class="card mb-4">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Line Items</h6>
                <button type="button" class="btn btn-light btn-sm" id="add-item">+ Add Item</button>
            </div>
            <div class="card-body" id="items-container">
                <div class="row g-3 mb-3 item-row">
                    <div class="col-md-4">
                        <label class="form-label">Product Name</label>
                        <input type="text" class="form-control" name="OrderItem[__new__][product_name]" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Qty</label>
                        <input type="number" class="form-control" name="OrderItem[__new__][quantity]" step="any" min="0" value="1" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Unit Price</label>
                        <input type="text" class="form-control" name="OrderItem[__new__][unit_price]" step="any" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Line Total</label>
                        <input type="text" class="form-control" name="OrderItem[__new__][line_total]" step="any" readonly>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <input type="text" class="form-control" name="OrderItem[__new__][notes]">
                    </div>
                    <button type="button" class="btn btn-outline-danger btn-sm remove-row">Remove</button>
                    <hr>
                </div>
                <template id="item-template">
                    <div class="row g-3 mb-3 item-row">
                        <div class="col-md-4">
                            <label class="form-label">Product Name</label>
                            <input type="text" class="form-control" name="OrderItem[__INDEX__][product_name]" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Qty</label>
                            <input type="number" class="form-control" name="OrderItem[__INDEX__][quantity]" step="any" min="0" value="1" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Unit Price</label>
                            <input type="text" class="form-control" name="OrderItem[__INDEX__][unit_price]" step="any" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Line Total</label>
                            <input type="text" class="form-control" name="OrderItem[__INDEX__][line_total]" step="any" readonly>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <input type="text" class="form-control" name="OrderItem[__INDEX__][notes]">
                        </div>
                        <button type="button" class="btn btn-outline-danger btn-sm remove-row">Remove</button>
                        <hr>
                    </div>
                </template>
            </div>
        </div>

        <div class="form-group mt-4">
            <?= Html::submitButton('Create Order', ['class' => 'btn btn-primary', 'name' => 'order-button']) ?>
            <?= Html::a('Cancel', ['index'], ['class' => 'btn btn-outline-secondary ms-2']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>

<?php
// Load zones via AJAX for the pricing preview
$this->registerJs(<<<'JS'
(function () {
    let zoneIndex = 0;
    let itemIndex = 0;
    const $zones = $('#zone-select');

    function loadZones() {
        $.get(window.KD_ORDER_AJAX.zones).done(function (res) {
            $zones.empty().append('<option value="">Select zone</option>');
            res.zones.forEach(function (z) {
                $zones.append('<option value="' + z.id + '" data-currency="' + z.currency + '">' + z.zone_code + ' — ' + z.name + '</option>');
            });
        });
    }

    $('#refresh-zones').on('click', loadZones);
    loadZones();

    // Wire currency select to zone currency
    $zones.on('change', function () {
        const cur = $(this).find(':selected').data('currency') || 'USD';
        $('#order-currency').val(cur);
    });

    $('#add-address').on('click', function () {
        const tpl = $('#address-template').html().replace(/__INDEX__/g, 'addr_' + zoneIndex++);
        $('#addresses-container').append(tpl);
    });

    $('#add-item').on('click', function () {
        const tpl = $('#item-template').html().replace(/__INDEX__/g, 'item_' + itemIndex++);
        $('#items-container').append(tpl);
    });

    $(document).on('click', '.remove-row', function () {
        $(this).closest('.address-row, .item-row').remove();
    });

    $(document).on('input', '[name*="[quantity]"], [name*="[unit_price]"]', function () {
        const $row = $(this).closest('.item-row');
        const qty = parseFloat($row.find('[name*="[quantity]"]').val()) || 0;
        const price = parseFloat($row.find('[name*="[unit_price]"]').val()) || 0;
        $row.find('[name*="[line_total]"]').val((qty * price).toFixed(2));
    });
})();
JS
, View::POS_READY);