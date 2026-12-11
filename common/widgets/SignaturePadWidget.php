<?php

declare(strict_types=1);

namespace common\widgets;

use Yii;
use yii\helpers\Html;
use yii\web\View;

/**
 * SignaturePadWidget — reusable HTML5 Canvas Proof of Delivery (POD)
 * signature pad wired to form submission.
 *
 * Renders a `<canvas class="kd-signature-pad">` with built-in pointer/touch
 * drawing support. On form submit the canvas is synchronously exported to a
 * PNG `File` and attached to the multipart form as a real file input named
 * `$inputName`, so `UploadedFile::getInstanceByName('signature')` works in
 * the controller (no extra JS bridge required; CSRF-protected POST intact).
 *
 * @property string      $canvasId     Canvas element id (default 'signatureCanvas')
 * @property string      $inputName    Name of the generated file input (default 'signature')
 * @property string      $formSelector CSS selector of the form to attach to (default '.proof-form')
 * @property string|null $clearButtonId Id of an external clear button (optional)
 * @property int         $height       Internal canvas height (default 165)
 */
class SignaturePadWidget extends BaseWidget
{
    public string $canvasId = 'signatureCanvas';
    public string $inputName = 'signature';
    public string $formSelector = '.proof-form';
    public ?string $clearButtonId = null;
    public int $height = 165;

    public function run(): string
    {
        Yii::$app->getView()->registerJs($this->buildJs(), View::POS_READY, 'signature-pad-' . $this->canvasId);

        $clear = '';
        if ($this->clearButtonId !== null) {
            $clear = '<button type="button" id="' . Html::encode($this->clearButtonId) . '"'
                . ' class="btn btn-outline-secondary btn-sm mt-2">'
                . Html::encode(Yii::t('app', 'Clear')) . '</button>';
        }

        $canvas = '<canvas id="' . Html::encode($this->canvasId) . '" class="kd-signature-pad"'
            . ' height="' . (int) $this->height . '"'
            . ' aria-label="' . Html::encode(Yii::t('app', 'Signature pad')) . '"></canvas>';

        return Html::tag('div', $canvas . $clear, ['class' => 'kd-signature-wrapper']);
    }

    /**
     * Self-contained drawing + form-attachment script. No portal JS required.
     */
    private function buildJs(): string
    {
        $cid = $this->canvasId;
        $iname = $this->inputName;
        $fsel = $this->formSelector;
        $clearId = $this->clearButtonId ?? 'sig-clear-' . $cid;

        return <<<JS
(function () {
    var canvas = document.getElementById('{$cid}');
    if (!canvas) return;
    var ctx = canvas.getContext('2d');
    var drawing = false;

    function setup() {
        var rect = canvas.getBoundingClientRect();
        var w = rect.width || 400;
        canvas.width = w;
        canvas.height = {$this->height};
        ctx.strokeStyle = '#0F1C2E';
        ctx.lineWidth = 2.2;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
    }
    setup();
    window.addEventListener('resize', setup);

    function pos(e) {
        var r = canvas.getBoundingClientRect();
        var x = (e.touches ? e.touches[0].clientX : e.clientX) - r.left;
        var y = (e.touches ? e.touches[0].clientY : e.clientY) - r.top;
        return { x: x, y: y };
    }
    function start(e) {
        e.preventDefault();
        drawing = true;
        var p = pos(e);
        ctx.beginPath();
        ctx.moveTo(p.x, p.y);
    }
    function move(e) {
        if (!drawing) return;
        e.preventDefault();
        var p = pos(e);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
    }
    function end() { drawing = false; }

    canvas.addEventListener('pointerdown', start);
    canvas.addEventListener('pointermove', move);
    window.addEventListener('pointerup', end);
    canvas.addEventListener('touchstart', start, { passive: false });
    canvas.addEventListener('touchmove', move, { passive: false });
    canvas.addEventListener('touchend', end);

    function clearPad() { ctx.clearRect(0, 0, canvas.width, canvas.height); }
    window.kampuClearSignaturePad = clearPad;

    var btn = document.getElementById('{$clearId}');
    if (btn) { btn.addEventListener('click', clearPad); }

    var form = document.querySelector('{$fsel}');
    if (form) {
        form.addEventListener('submit', function () {
            var dataUrl = canvas.toDataURL('image/png');
            // Skip blank canvases (compare against an empty canvas of the same size).
            var blank = document.createElement('canvas');
            blank.width = canvas.width;
            blank.height = canvas.height;
            if (dataUrl === blank.toDataURL('image/png')) return;

            // Synchronously decode the PNG data URL into a File and attach a
            // hidden <input type="file"> so multipart POST carries the file.
            var base64 = dataUrl.split(',')[1];
            var binary = atob(base64);
            var bytes = new Uint8Array(binary.length);
            for (var i = 0; i < binary.length; i++) { bytes[i] = binary.charCodeAt(i); }
            var file = new File([bytes], 'signature.png', { type: 'image/png' });

            var old = form.querySelector('input[name="{$iname}"]');
            if (old) old.remove();
            var dt = new DataTransfer();
            dt.items.add(file);
            var input = document.createElement('input');
            input.type = 'file';
            input.name = '{$iname}';
            input.files = dt.files;
            input.style.display = 'none';
            form.appendChild(input);
        });
    }
})();
JS;
    }
}
