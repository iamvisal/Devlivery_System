<?php

declare(strict_types=1);

/**
 * @var common\widgets\ConfirmModalWidget $this
 * @var string                            $id
 * @var string                            $title
 * @var string                            $message
 * @var string                            $variant
 * @var string                            $confirmLabel
 * @var string                            $cancelLabel
 * @var string|null                       $formAction
 * @var string                            $formMethod
 * @var string|null                       $formId
 * @var string|null                       $confirmJs
 * @var array                             $htmlOptions
 * @var string                            $csrfParam
 * @var string                            $csrfToken
 */

use yii\helpers\Html;

$variantClass = match ($variant) {
    'danger' => 'border-danger text-danger',
    'warning' => 'border-warning text-warning',
    'info' => 'border-info text-info',
    default => 'border-primary text-primary',
};

$modalClasses = trim('modal fade confirm-modal ' . ($htmlOptions['class'] ?? ''));
$modalOptions = ['class' => $modalClasses, 'id' => $id, 'tabindex' => '-1', 'aria-hidden' => 'true'];
$modalOptions = array_merge($modalOptions, $htmlOptions);

// Hidden CSRF-protected POST form (rendered inside the modal body when formAction is set).
$formHtml = '';
if ($formAction !== null) {
    $formHtml = Html::beginForm($formAction, $formMethod, [
        'id' => $formId ?? ($id . '-form'),
        'class' => 'd-none',
        'data-confirm' => Html::encode(Yii::t('app', 'Are you sure you want to proceed?')),
    ]);
    $formHtml .= Html::hiddenInput($csrfParam, $csrfToken);
    $formHtml .= Html::endForm();
}

echo Html::tag('div',
    '<div class="modal-dialog modal-dialog-centered modal-sm">'
    . '<div class="modal-content border-0 rounded-4 shadow ' . $variantClass . '">'
    . '<div class="modal-header bg-white border-bottom">'
    . '<h5 class="modal-title fw-bold">' . Html::encode($title) . '</h5>'
    . '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="' . Html::encode(Yii::t('app', 'Close')) . '"></button>'
    . '</div>'
    . '<div class="modal-body text-center p-4">'
    . '<div class="fs-4 mb-3">' . match ($variant) {
        'danger' => '<i class="bi bi-exclamation-triangle-fill text-danger"></i>',
        'warning' => '<i class="bi bi-exclamation-triangle-fill text-warning"></i>',
        'info' => '<i class="bi bi-info-circle-fill text-info"></i>',
        default => '<i class="bi bi-question-circle-fill text-primary"></i>',
    } . '</div>'
    . '<div class="small text-muted mb-4">' . Html::encode($message) . '</div>'
    . $formHtml
    . '<div class="d-flex gap-2 justify-content-center">'
    . '<button type="button" class="btn btn-outline-secondary flex-grow-1" data-bs-dismiss="modal">'
    . Html::encode($cancelLabel) . '</button>'
    . ($formAction !== null
        ? '<button type="submit" form="' . ($formId ?? ($id . '-form')) . '" class="btn flex-grow-1 btn-' . $variant . '">'
        . Html::encode($confirmLabel) . '</button>'
        : '<button type="button" class="btn flex-grow-1 btn-' . $variant . '" onclick="' . Html::encode($confirmJs ?? 'return false;') . '">'
        . Html::encode($confirmLabel) . '</button>')
    . '</div>'
    . '</div>'
    . '</div>'
    . '</div>', $modalOptions);
