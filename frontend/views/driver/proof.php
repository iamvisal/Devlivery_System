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
    #sig-canvas {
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

    <form method="post" action="<?= Url::toRoute('driver/proof', ['id' => $delivery->id]) ?>" enctype="multipart/form-data">
        <?= Html::csrfField() ?>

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
                <button type="button" class="btn btn-sm btn-outline-secondary" id="sig-clear">Clear</button>
            </div>
            <div class="card-body p-3">
                <canvas id="sig-canvas"></canvas>
                <div class="small text-muted">Sign above with your finger or mouse. Optional but recommended.</div>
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
                <div class="small text-muted">Location fills automatically when available.</div>
            </div>
        </div>

        <button type="submit" class="btn btn-success w-100" style="min-height: 60px; font-size: 1.1rem">
            &#10003; Confirm delivery
        </button>
    </form>
</div>

<script>
    (function () {
        // --- Signature pad (pointer events: finger + mouse) ---
        var canvas = document.getElementById('sig-canvas');
        var ctx = canvas.getContext('2d');
        var drawing = false;
        var hasInk = false;

        function fit() {
            var ratio = window.devicePixelRatio || 1;
            var w = canvas.clientWidth * ratio;
            var h = canvas.clientHeight * ratio;
            if (canvas.width !== w) {
                canvas.width = w;
                canvas.height = h;
            }
            ctx.scale(ratio, ratio);
            ctx.lineWidth = 2.5;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.strokeStyle = '#111';
        }
        fit();

        function pos(e) {
            var r = canvas.getBoundingClientRect();
            return [e.clientX - r.left, e.clientY - r.top];
        }

        canvas.addEventListener('pointerdown', function (e) {
            drawing = true;
            var p = pos(e);
            ctx.beginPath();
            ctx.moveTo(p[0], p[1]);
        });
        canvas.addEventListener('pointermove', function (e) {
            if (!drawing) {
                return;
            }
            var p = pos(e);
            ctx.lineTo(p[0], p[1]);
            ctx.stroke();
            hasInk = true;
        });
        ['pointerup', 'pointerleave'].forEach(function (ev) {
            canvas.addEventListener(ev, function () {
                drawing = false;
            });
        });

        document.getElementById('sig-clear').addEventListener('click', function () {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            hasInk = false;
        });

        // Attach the signature to the form as a PNG file on submit.
        var form = document.querySelector('form[enctype="multipart/form-data"]');
        form.addEventListener('submit', function () {
            if (!hasInk) {
                return; // signature is optional; skip when untouched
            }
            var url = canvas.toDataURL('image/png');
            fetch(url)
                .then(function (r) { return r.blob(); })
                .then(function (blob) {
                    var file = new File([blob], 'signature.png', { type: 'image/png' });
                    var input = document.createElement('input');
                    input.type = 'file';
                    input.name = 'signature';
                    var dt = new DataTransfer();
                    dt.items.add(file);
                    input.files = dt.files;
                    input.style.display = 'none';
                    form.appendChild(input);
                })
                .catch(function () {
                    alert('Could not attach the signature — the delivery will complete without it.');
                });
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
