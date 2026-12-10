<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Driver $driver */
/** @var common\models\Delivery $delivery */
/** @var common\models\DeliveryAttempt $attempt */

use common\models\DeliveryAttempt;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Record attempt — ' . $delivery->delivery_code;
?>
<style>
    .driver-wrap { max-width: 540px; margin: 0 auto; }
    .job-card { border: 1px solid var(--bs-border-color); border-radius: .9rem; margin-bottom: 1rem; }
</style>
<div class="driver-wrap">
    <a class="small text-decoration-none" href="<?= Url::toRoute('driver/job', ['id' => $delivery->id]) ?>">&larr; Back to job</a>
    <h1 class="h4 fw-bold my-2">Record attempt &mdash; <?= Html::encode($delivery->delivery_code) ?></h1>

    <?php $form = ActiveForm::begin([
        'method' => 'post',
        'action' => Url::toRoute('driver/attempt', ['id' => $delivery->id]),
        'fieldConfig' => ['template' => '{input}{hint}{error}'],
    ]); ?>

    <div class="job-card mb-3">
        <div class="card-body p-3">
            <?= $form->field($attempt, 'outcome')->dropDownList(
                DeliveryAttempt::OUTCOME_MAP,
                ['class' => 'form-select', 'style' => 'min-height: 56px']
            ) ?>
            <?= $form->field($attempt, 'note')->textarea([
                'class' => 'form-control',
                'rows' => 3,
                'placeholder' => 'What happened? (customer absent, wrong address, ...)',
            ]) ?>
            <div class="row">
                <div class="col-6">
                    <?= $form->field($attempt, 'latitude')->input('number', [
                        'class' => 'form-control',
                        'step' => 'any',
                        'placeholder' => 'Latitude',
                    ])->label('Latitude (auto)') ?>
                </div>
                <div class="col-6">
                    <?= $form->field($attempt, 'longitude')->input('number', [
                        'class' => 'form-control',
                        'step' => 'any',
                        'placeholder' => 'Longitude',
                    ])->label('Longitude (auto)') ?>
                </div>
            </div>
            <button class="btn btn-danger w-100" style="min-height: 56px" type="submit">Save attempt</button>
        </div>
    </div>

    <div class="small text-muted text-center">
        &#9888; A failed attempt moves the delivery to <strong>Failed</strong> — use "Return to sender" afterwards if the order goes back.
    </div>
    <?php ActiveForm::end(); ?>
</div>

<script>
    // Auto-fill the current position when the browser allows it.
    (function () {
        if (!navigator.geolocation) {
            return;
        }
        navigator.geolocation.getCurrentPosition(function (pos) {
            var lat = document.querySelector('input[name="DeliveryAttempt[latitude]"]');
            var lng = document.querySelector('input[name="DeliveryAttempt[longitude]"]');
            if (lat) {
                lat.value = pos.coords.latitude.toFixed(7);
            }
            if (lng) {
                lng.value = pos.coords.longitude.toFixed(7);
            }
        }, function () {
            // Location is optional; ignore denial.
        });
    })();
</script>
