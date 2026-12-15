<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Driver $driver */
/** @var common\models\Delivery $delivery */

use common\widgets\SignaturePadWidget;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Proof of delivery') . ' - ' . $delivery->delivery_code;
?>
<div class="driver-wrap mx-auto" style="max-width:540px;">
    <a class="small text-decoration-none" href="<?= Url::toRoute(['driver/job', 'id' => $delivery->id]) ?>">&larr; <?= Yii::t('app', 'Back to job') ?></a>
    <h1 class="h4 fw-bold my-2"><?= Yii::t('app', 'Complete delivery') ?> &mdash; <?= Html::encode($delivery->delivery_code) ?></h1>

    <?php $form = \yii\bootstrap5\ActiveForm::begin([
        'method' => 'post',
        'action' => Url::toRoute(['driver/proof', 'id' => $delivery->id]),
        'options' => ['enctype' => 'multipart/form-data', 'class' => 'proof-form'],
    ]); ?>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-transparent fw-bold"><?= Yii::t('app', 'Delivery photo') ?> <span class="text-danger">*</span></div>
        <div class="card-body">
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" capture="environment"
                   class="form-control" required style="min-height:56px">
            <div class="small text-muted mt-2"><?= Yii::t('app', 'Photo of the package with the customer / at the drop-off. Max 8 MB.') ?></div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-transparent fw-bold d-flex justify-content-between align-items-center gap-2">
            <span><?= Yii::t('app', 'Customer signature') ?></span>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="sig-clear"><?= Yii::t('app', 'Clear') ?></button>
        </div>
        <div class="card-body">
            <?= SignaturePadWidget::widget([
                'canvasId' => 'signatureCanvas',
                'inputName' => 'signature',
                'formSelector' => '.proof-form',
                'clearButtonId' => 'sig-clear',
            ]) ?>
            <div class="small text-muted mt-2"><?= Yii::t('app', 'Sign above with your finger or mouse. Optional but recommended.') ?></div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-6">
                    <label class="form-label small text-muted" for="proof-lat"><?= Yii::t('app', 'Latitude') ?></label>
                    <input id="proof-lat" type="number" step="any" name="proof[latitude]" class="form-control" style="min-height:48px" placeholder="<?= Yii::t('app', 'Latitude') ?>">
                </div>
                <div class="col-6">
                    <label class="form-label small text-muted" for="proof-lng"><?= Yii::t('app', 'Longitude') ?></label>
                    <input id="proof-lng" type="number" step="any" name="proof[longitude]" class="form-control" style="min-height:48px" placeholder="<?= Yii::t('app', 'Longitude') ?>">
                </div>
            </div>
            <div class="small text-muted mt-2"><?= Yii::t('app', 'Location fills automatically when available.') ?></div>
        </div>
    </div>

    <button type="submit" class="btn btn-success w-100" style="min-height:56px;font-size:1.05rem;">
        <?= Yii::t('app', 'Confirm delivery') ?>
    </button>

    <?php \yii\bootstrap5\ActiveForm::end(); ?>
</div>

<?php
$this->registerJs(<<<'JS'
(function () {
    if (!navigator.geolocation) return;
    navigator.geolocation.getCurrentPosition(function (pos) {
        var lat = document.querySelector('input[name="proof[latitude]"]');
        var lng = document.querySelector('input[name="proof[longitude]"]');
        if (lat && !lat.value) lat.value = pos.coords.latitude.toFixed(7);
        if (lng && !lng.value) lng.value = pos.coords.longitude.toFixed(7);
    }, function () {});
})();
JS);
?>
