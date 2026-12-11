<?php

declare(strict_types=1);

/**
 * @var common\widgets\FormInputWidget $this
 * @var string|null                    $name
 * @var mixed                          $value
 * @var object|null                    $model
 * @var string|null                    $attribute
 * @var string                         $type
 * @var string|null                    $label
 * @var string|null                    $icon
 * @var string|null                    $suffix
 * @var string|null                    $placeholder
 * @var string|null                    $helper
 * @var bool                           $required
 * @var array                          $items
 * @var bool                           $multiple
 * @var array                          $options
 * @var array                          $fieldOptions
 * @var array|null                     $validationError
 */

use yii\bootstrap5\ActiveField;
use yii\helpers\Html;

$name = (string) ($name ?? '');
$value = $value;
$type = $type;
$label = $label;
$icon = $icon;
$suffix = $suffix;
$placeholder = $placeholder;
$helper = $helper;
$required = (bool) $required;
$multiple = (bool) $multiple;
$options = (array) $options;
$fieldOptions = (array) $fieldOptions;

// Merge required into options (ActiveField will also add its own required class).
if ($required) {
    $options['required'] = 'required';
}
if ($placeholder !== null) {
    $options['placeholder'] = $placeholder;
}

// Common base classes shared by every input type.
$inputClass = 'form-control' . ($multiple ? ' select2' : '');
if ($type === 'file') {
    $inputClass = 'form-control';
}

// Build the input element.
$input = '';
switch ($type) {
    case 'select':
        $input = Html::dropDownList($name, $value, $items, array_merge([
            'class' => 'form-select',
            'multiple' => $multiple ? 'multiple' : null,
        ], $options));
        break;
    case 'textarea':
        $input = Html::textarea($name, $value, array_merge([
            'class' => $inputClass,
            'rows' => 4,
        ], $options));
        break;
    case 'file':
        $input = Html::fileInput($name, $value, array_merge([
            'class' => 'form-control',
            'multiple' => $multiple ? 'multiple' : null,
            'accept' => $options['accept'] ?? null,
        ], $options));
        break;
    default:
        $inputType = in_array($type, ['text', 'tel', 'email', 'number'], true) ? $type : 'text';
        $input = Html::input($inputType, $name, $value, array_merge([
            'class' => $inputClass,
        ], $options));
        break;
}

// Wrap with optional icon prefix / suffix text.
$inputWrapper = $input;
if ($icon !== null || $suffix !== null) {
    $prefixHtml = $icon !== null
        ? '<span class="input-group-text bg-white border-end-0"><i class="bi ' . Html::encode($icon) . ' text-muted"></i></span>'
        : '';
    $suffixHtml = $suffix !== null
        ? '<span class="input-group-text border-start-0 bg-white">' . Html::encode($suffix) . '</span>'
        : '';
    $inputWrapper = '<div class="input-group">' . $prefixHtml . $input . $suffixHtml . '</div>';
}

// Validation error text (ActiveForm mode).
$errorHtml = '';
if ($model !== null && $attribute !== null) {
    $errorHtml = Html::error($model, $attribute, [
        'class' => 'invalid-feedback d-block',
        'encode' => false,
    ]);
}

// Label markup.
$labelHtml = '';
if ($label !== false) {
    $labelText = $label !== null ? $label : ($attribute ?? $name);
    $labelHtml = '<label class="form-label small fw-semibold' . ($required ? ' required' : '') . '">'
        . Html::encode($labelText)
        . ($required ? ' <span class="text-danger">*</span>' : '')
        . '</label>';
}

// Assemble the field.
$fieldClasses = trim('form-input-widget mb-3 ' . ($fieldOptions['class'] ?? ''));
$fieldOptions['class'] = $fieldClasses;

echo Html::tag('div',
    $labelHtml
    . $inputWrapper
    . ($helper !== null ? '<div class="form-text small text-muted mt-1">' . Html::encode($helper) . '</div>' : '')
    . $errorHtml,
    $fieldOptions);
