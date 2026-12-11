<?php

declare(strict_types=1);

namespace common\widgets;

use Yii;
use yii\helpers\Html;

/**
 * ConfirmModalWidget — reusable Bootstrap 5 confirmation dialog modal for
 * destructive or critical actions (Cancel Order, Return Delivery, Mark Failed,
 * Delete Record, Logout). Supports configurable title, message, severity
 * variant (danger/warning/primary), confirm/cancel labels, and either a
 * CSRF-protected POST form or an AJAX submission via a JS callback.
 *
 * All visible labels are wrapped in `Yii::t('app', ...)`.
 *
 * Usage (POST form):
 *   echo ConfirmModalWidget::widget([
 *       'id' => 'confirmDeleteModal',
 *       'title' => Yii::t('app', 'Delete this order?'),
 *       'message' => Yii::t('app', 'This cannot be undone.'),
 *       'variant' => 'danger',
 *       'confirmLabel' => Yii::t('app', 'Delete'),
 *       'cancelLabel' => Yii::t('app', 'Cancel'),
 *       'formAction' => Url::to(['order/delete', 'id' => $model->id]),
 *       'formMethod' => 'post',
 *   ]);
 *
 * Usage (AJAX callback):
 *   echo ConfirmModalWidget::widget([
 *       'id' => 'confirmReturnModal',
 *       'title' => Yii::t('app', 'Return delivery?'),
 *       'confirmJs' => 'kampuAdmin.returnDelivery(' . $delivery->id . ')',
 *   ]);
 *
 * @property string      $id          Modal id
 * @property string      $title       Modal title (translated)
 * @property string      $message     Body message (translated)
 * @property string      $variant     'danger' | 'warning' | 'primary' | 'info'
 * @property string      $confirmLabel Confirm button label (translated)
 * @property string      $cancelLabel Cancel button label (translated)
 * @property string|null $formAction  When set, a CSRF-protected POST form posts here on confirm
 * @property string      $formMethod  'post' (default)
 * @property string|null $formId      HTML id for the hidden form
 * @property string|null $confirmJs   JS expression invoked on confirm (used when no formAction)
 * @property array       $htmlOptions Extra attributes for the modal wrapper
 */
class ConfirmModalWidget extends BaseWidget
{
    public string $id = 'confirmModal';
    public string $title = 'Confirm action';
    public string $message = 'Are you sure you want to proceed?';
    public string $variant = 'danger';
    public string $confirmLabel = 'Confirm';
    public string $cancelLabel = 'Cancel';
    public ?string $formAction = null;
    public string $formMethod = 'post';
    public ?string $formId = null;
    public ?string $confirmJs = null;
    public array $htmlOptions = [];

    public function run(): string
    {
        return $this->renderWidgetView('default', [
            'id' => $this->id,
            'title' => $this->title,
            'message' => $this->message,
            'variant' => $this->variant,
            'confirmLabel' => $this->confirmLabel,
            'cancelLabel' => $this->cancelLabel,
            'formAction' => $this->formAction,
            'formMethod' => $this->formMethod,
            'formId' => $this->formId,
            'confirmJs' => $this->confirmJs,
            'htmlOptions' => $this->htmlOptions,
            'csrfParam' => Yii::$app->request->csrfParam,
            'csrfToken' => Yii::$app->request->csrfToken,
        ]);
    }
}
