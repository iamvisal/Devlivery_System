<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\OrderForm $model */
/** @var array $customers */

use common\enums\PaymentMethod;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$isNew = !isset($order);
$items = array_values($model->items);
if ($items === []) {
    $items = [['item_name' => '', 'quantity' => 1, 'unit_price' => '0.00']];
}
$feeInputId = Html::getInputId($model, 'delivery_fee');
?>

<?php $form = ActiveForm::begin(['id' => 'order-form', 'options' => ['class' => 'dms-order-form']]); ?>

<div class="row g-3">
    <div class="col-xl-8 d-flex flex-column gap-3">

        <!-- 1. Order details -->
        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title"><span class="dms-step">1</span> Order details</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6"><?= $form->field($model, 'customer_id')->dropDownList($customers, ['prompt' => 'Select a customer']) ?></div>
                    <div class="col-md-3">
                        <?= $form->field($model, 'delivery_fee', [
                            'inputTemplate' => '<div class="input-group"><span class="input-group-text">$</span>{input}</div>',
                        ])->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0]) ?>
                    </div>
                    <div class="col-md-3">
                        <?= $form->field($model, 'payment_method')
                            ->dropDownList(PaymentMethod::labels(), ['disabled' => !$isNew])
                            ->hint($isNew ? null : 'Locked after the order is created.') ?>
                    </div>
                    <div class="col-12"><?= $form->field($model, 'notes')->textarea(['rows' => 2, 'placeholder' => 'Handling instructions, references, etc.']) ?></div>
                </div>
            </div>
        </section>

        <!-- 2. Items -->
        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title"><span class="dms-step">2</span> Items</h2>
                <button type="button" class="btn btn-sm btn-outline-primary" id="addOrderItem"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add item</button>
            </div>
            <div class="table-responsive">
                <table class="table dms-table items-table dms-form-items">
                    <thead>
                    <tr>
                        <th scope="col" class="dms-col-idx">#</th>
                        <th scope="col">Item name</th>
                        <th scope="col" class="dms-col-qty">Qty</th>
                        <th scope="col" class="dms-col-price">Unit price</th>
                        <th scope="col" class="dms-col-line text-end">Line total</th>
                        <th scope="col" class="dms-col-remove"><span class="visually-hidden">Remove</span></th>
                    </tr>
                    </thead>
                    <tbody id="orderItemsBody">
                    <?php foreach ($items as $i => $item): ?>
                        <tr>
                            <td class="dms-col-idx dms-line-idx"><?= $i + 1 ?></td>
                            <td><?= Html::textInput("OrderForm[items][{$i}][item_name]", $item['item_name'] ?? '', ['class' => 'form-control', 'id' => "items-{$i}-name", 'placeholder' => 'Item description', 'aria-label' => 'Item name']) ?></td>
                            <td><?= Html::textInput("OrderForm[items][{$i}][quantity]", $item['quantity'] ?? 1, ['class' => 'form-control text-end', 'type' => 'number', 'min' => 1, 'id' => "items-{$i}-qty", 'aria-label' => 'Quantity']) ?></td>
                            <td><?= Html::textInput("OrderForm[items][{$i}][unit_price]", $item['unit_price'] ?? '0.00', ['class' => 'form-control text-end', 'type' => 'number', 'step' => '0.01', 'min' => 0, 'id' => "items-{$i}-price", 'aria-label' => 'Unit price']) ?></td>
                            <td class="text-end dms-num dms-line-total">—</td>
                            <td class="dms-col-remove"><button type="button" class="btn btn-sm btn-light dms-btn-icon remove-order-item" title="Remove item" aria-label="Remove item"><i class="bi bi-trash3" aria-hidden="true"></i></button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($model->hasErrors('items')): ?>
                <div class="dms-items-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> <?= Html::encode($model->getFirstError('items')) ?></div>
            <?php endif; ?>
        </section>

        <!-- 3. Addresses -->
        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title"><span class="dms-step">3</span> Addresses</h2>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="dms-address-block">
                            <div class="dms-address-title"><i class="bi bi-box-arrow-up" aria-hidden="true"></i> Pickup</div>
                            <?= $form->field($model, 'pickup_address')->textInput(['placeholder' => 'Street, district, city']) ?>
                            <div class="row g-2">
                                <div class="col-sm-6"><?= $form->field($model, 'pickup_recipient')->textInput() ?></div>
                                <div class="col-sm-6"><?= $form->field($model, 'pickup_phone')->textInput(['type' => 'tel']) ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="dms-address-block">
                            <div class="dms-address-title"><i class="bi bi-geo-alt" aria-hidden="true"></i> Delivery</div>
                            <?= $form->field($model, 'delivery_address')->textarea(['rows' => 2, 'placeholder' => 'Street, district, city']) ?>
                            <div class="row g-2">
                                <div class="col-sm-6"><?= $form->field($model, 'delivery_recipient')->textInput() ?></div>
                                <div class="col-sm-6"><?= $form->field($model, 'delivery_phone')->textInput(['type' => 'tel']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- Summary + actions -->
    <div class="col-xl-4">
        <aside class="card dms-panel dms-form-summary">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Summary</h2>
            </div>
            <div class="card-body">
                <div class="dms-totals-list mw-100">
                    <div class="dms-totals-row"><span>Items</span><span class="dms-num" id="summaryLines">—</span></div>
                    <div class="dms-totals-row"><span>Items subtotal</span><span class="dms-num" id="summarySubtotal">—</span></div>
                    <div class="dms-totals-row"><span>Delivery fee</span><span class="dms-num" id="summaryFee">—</span></div>
                    <div class="dms-totals-row is-grand"><span>Estimated total</span><span class="dms-num" id="summaryTotal">—</span></div>
                </div>
                <p class="dms-meta mt-2 mb-0">The final total is calculated when the order is saved.</p>
            </div>
            <div class="card-footer d-grid gap-2">
                <?= Html::submitButton(
                    '<i class="bi bi-check2" aria-hidden="true"></i> ' . ($isNew ? 'Create order' : 'Save changes'),
                    ['class' => 'btn btn-primary', 'encode' => false]
                ) ?>
                <?= Html::a('Cancel', $isNew ? ['index'] : ['view', 'id' => $order->id], ['class' => 'btn btn-light']) ?>
            </div>
        </aside>
    </div>
</div>

<?php ActiveForm::end(); ?>

<template id="orderItemTemplate">
    <tr>
        <td class="dms-col-idx dms-line-idx"></td>
        <td><input type="text" name="OrderForm[items][__INDEX__][item_name]" class="form-control" id="items-__INDEX__-name" placeholder="Item description" aria-label="Item name"></td>
        <td><input type="number" name="OrderForm[items][__INDEX__][quantity]" value="1" min="1" class="form-control text-end" id="items-__INDEX__-qty" aria-label="Quantity"></td>
        <td><input type="number" name="OrderForm[items][__INDEX__][unit_price]" value="0.00" step="0.01" min="0" class="form-control text-end" id="items-__INDEX__-price" aria-label="Unit price"></td>
        <td class="text-end dms-num dms-line-total">—</td>
        <td class="dms-col-remove"><button type="button" class="btn btn-sm btn-light dms-btn-icon remove-order-item" title="Remove item" aria-label="Remove item"><i class="bi bi-trash3" aria-hidden="true"></i></button></td>
    </tr>
</template>

<?php
// Display-only live totals. Does not touch field names or submitted values;
// add/remove rows are still handled by the existing app script.
$feeId = json_encode($feeInputId);
$this->registerJs(<<<JS
(function () {
    var form = document.getElementById('order-form');
    var body = document.getElementById('orderItemsBody');
    if (!form || !body) { return; }
    var fee = document.getElementById({$feeId});
    var money = function (n) {
        return '$' + n.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    };
    var setText = function (id, text) {
        var el = document.getElementById(id);
        if (el) { el.textContent = text; }
    };
    function recalc() {
        var subtotal = 0, lines = 0, units = 0;
        Array.prototype.forEach.call(body.querySelectorAll('tr'), function (tr, i) {
            var idx = tr.querySelector('.dms-line-idx');
            if (idx) { idx.textContent = i + 1; }
            var q = tr.querySelector('[name$="[quantity]"]');
            var p = tr.querySelector('[name$="[unit_price]"]');
            if (!q || !p) { return; }
            var qty = parseFloat(q.value) || 0;
            var line = qty * (parseFloat(p.value) || 0);
            var out = tr.querySelector('.dms-line-total');
            if (out) { out.textContent = money(line); }
            subtotal += line;
            lines += 1;
            units += Math.max(0, Math.round(qty));
        });
        var feeValue = fee ? (parseFloat(fee.value) || 0) : 0;
        setText('summaryLines', lines + (lines === 1 ? ' line' : ' lines') + ' · ' + units + (units === 1 ? ' unit' : ' units'));
        setText('summarySubtotal', money(subtotal));
        setText('summaryFee', money(feeValue));
        setText('summaryTotal', money(subtotal + feeValue));
    }
    form.addEventListener('input', recalc);
    new MutationObserver(recalc).observe(body, {childList: true});
    recalc();
})();
JS);
?>