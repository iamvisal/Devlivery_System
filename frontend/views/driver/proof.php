<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Driver $driver */
/** @var common\models\Delivery $delivery */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Proof of delivery — ' . $delivery->delivery_code;
?>
<style>
    .driver-wrap { max-width: 540px; margin: 0 auto; }
    .job-card { border: 1px solid var(--bs-border-color); border-radius: .9rem; margin-bottom: 1rem; }
    #signatureCanvas {
        width: 100%;
        height: 160px;
        background: #fff;
        border: 2px dashed var(--bs-border-color);
        border-radius: .5rem;
        touch-action: none;
        cursor: crosshair;
    }
</style>
<div class="driver-wrap">
    <a class="small text-decoration-none" href="<?= Url::toRoute('driver/job', ['id' => $delivery->id]) ?>">&larr; Back to job</a>
    <h1 class="h4 fw-bold my-2">Complete delivery &mdash; <?= Html::encode($delivery->delivery_code) ?></h1>

    <?php $form = \yii\bootstrap5\ActiveForm::begin([
        'method' => 'post',
        'action' => Url::toRoute('driver/proof', ['id' => $delivery->id]),
        'options' => ['enctype' => 'multipart/form-data', 'class' => 'proof-form'],
    ]); ?>

    <div class="job-card">
        <div class="card-header p-3 fw-bold">Delivery photo <span class="text-danger">*</span></div>
        <div class="card-body p-3">
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" capture="environment"
                   class="form-control" required style="min-height: 56px">
            <div class="small text-muted">Photo of the package with the customer / at the drop-off. Max 8 MB.</div>
        </div>
    </div>

    <div class="job-card">
        <div class="card-header p-3 fw-bold d-flex justify-content-between align-items-center">
            <span>Customer signature</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="sig-clear">
                <?= Yii::t('app', 'Clear') ?>
            </button>
        </div>
        <div class="card-body p-3">
            <canvas id="signatureCanvas"></canvas>
            <div class="small text-muted"><?= Yii::t('app', 'Sign above with your finger or mouse. Optional but recommended.') ?></div>
        </div>
    </div>

    <div class="job-card">
        <div class="card-body p-3">
            <div class="row">
                <div class="col-6">
                    <input type="number" step="any" name="proof[latitude]" class="form-control" style="min-height: 48px" placeholder="Latitude">
                </div>
                <div class="col-6">
                    <input type="number" step="any" name="proof[longitude]" class="form-control" style="min-height: 48px" placeholder="Longitude">
                </div>
            </div>
            <div class="small text-muted"><?= Yii::t('app', 'Location fills automatically when available.') ?></div>
        </div>
    </div>

    <button type="submit" class="btn btn-success w-100" style="min-height: 60px; font-size: 1.1rem">
        &#10003; <?= Yii::t('app', 'Confirm delivery') ?>
    </button>

    <?php \yii\bootstrap5\ActiveForm::end(); ?>
</div>

<script>
/* Driver proof page JS — uses shared kampudispatch-shared.js signature pad. */
(function () {
    window.kampu.initSignatureCanvas('signatureCanvas');
    window.kampu.attachSignatureToForm('.proof-form', 'signatureCanvas', 'signature');

    document.getElementById('sig-clear').addEventListener('click', function () {
        window.kampu.clearSignaturePad('signatureCanvas');
    });

    // --- Auto location for the proof ---
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function (pos) {
            var lat = document.querySelector('input[name="proof[latitude]"]');
            var lng = document.querySelector('input[name="proof[longitude]"]');
            if (lat) {
                lat.value = pos.coords.latitude.toFixed(7);
            }
            if (lng) {
                lng.value = pos.coords.longitude.toFixed(7);
            }
        }, function () {});
    }
})();
</script>
