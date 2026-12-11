<?php

declare(strict_types=1);

namespace common\widgets;

use Yii;
use yii\bootstrap5\ActiveField;
use yii\helpers\Html;

/**
 * FormInputWidget — reusable styled form field component supporting text, tel,
 * email, number, select, textarea and file inputs with a consistent label,
 * icon prefix/suffix, helper text, required indicator, and Yii2 ActiveForm /
 * validation error state styling.
 *
 * All visible labels are wrapped in `Yii::t('app', ...)`.
 *
 * Usage inside an `ActiveForm::form($model)` context:
 *   echo FormInputWidget::widget([
 *       'model' => $model, 'attribute' => 'sender_name',
 *       'type' => 'text', 'label' => Yii::t('app', 'Sender name'),
 *       'icon' => 'bi-person', 'placeholder' => Yii::t('app', 'e.g. Dara Sok'),
 *   ]);
 *
 * Or standalone (no model):
 *   echo FormInputWidget::widget([
 *       'name' => 'sender_name', 'value' => $senderName,
 *       'type' => 'text', 'label' => Yii::t('app', 'Sender name'),
 *   ]);
 *
 * @property string|null $name      Input name (standalone mode)
 * @property mixed       $value     Input value
 * @property object|null $model     ActiveRecord model (ActiveForm mode)
 * @property string|null $attribute Model attribute (ActiveForm mode)
 * @property string      $type      'text'|'tel'|'email'|'number'|'select'|'textarea'|'file'
 * @property string|null $label     Field label (translated); hidden when false
 * @property string|null $icon      Bootstrap icon class shown as prefix (optional)
 * @property string|null $suffix    Text shown as suffix (e.g. currency symbol)
 * @property string|null $placeholder Placeholder text (translated)
 * @property string|null $helper    Helper/hint text below the input (translated)
 * @property bool        $required  Whether to show the required asterisk
 * @property array       $items     For 'type' => 'select': ['value' => 'label', ...]
 * @property bool        $multiple  For select/file multiple
 * @property array       $options   Extra HTML attributes for the input
 * @property array       $fieldOptions Extra HTML attributes for the field wrapper
 * @property array|null  $validationError Override error display (null = default)
 */
class FormInputWidget extends BaseWidget
{
    public ?string $name = null;
    public $value = null;
    public ?object $model = null;
    public ?string $attribute = null;
    public string $type = 'text';
    public ?string $label = null;
    public ?string $icon = null;
    public ?string $suffix = null;
    public ?string $placeholder = null;
    public ?string $helper = null;
    public bool $required = false;
    public array $items = [];
    public bool $multiple = false;
    public array $options = [];
    public array $fieldOptions = [];
    public ?array $validationError = null;

    public function run(): string
    {
        return $this->renderWidgetView('default', [
            'name' => $this->resolvedName(),
            'value' => $this->resolvedValue(),
            'model' => $this->model,
            'attribute' => $this->attribute,
            'type' => $this->type,
            'label' => $this->label,
            'icon' => $this->icon,
            'suffix' => $this->suffix,
            'placeholder' => $this->placeholder,
            'helper' => $this->helper,
            'required' => $this->required,
            'items' => $this->items,
            'multiple' => $this->multiple,
            'options' => $this->options,
            'fieldOptions' => $this->fieldOptions,
            'validationError' => $this->validationError,
        ]);
    }

    /**
     * Resolve the final input name (standalone: $name; ActiveForm: Html::getInputName).
     */
    public function resolvedName(): string
    {
        if ($this->model !== null && $this->attribute !== null) {
            return Html::getInputName($this->model, $this->attribute);
        }
        return (string) $this->name;
    }

    /**
     * Resolve the final input value (standalone: $value; ActiveForm: model value).
     */
    public function resolvedValue()
    {
        if ($this->model !== null && $this->attribute !== null) {
            return Html::getAttributeValue($this->model, $this->attribute);
        }
        return $this->value;
    }

    /**
     * Whether the input type renders as an <input> element (not select/textarea).
     */
    public function isPlainInput(): bool
    {
        return in_array($this->type, ['text', 'tel', 'email', 'number', 'file'], true);
    }
}
