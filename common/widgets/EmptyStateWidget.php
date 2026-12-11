<?php

declare(strict_types=1);

namespace common\widgets;

/**
 * EmptyStateWidget — consistent empty-state card with icon, message, and
 * optional action button for empty tables / queues.
 *
 * @property string|null $icon    Bootstrap icon class (default 'bi-inbox')
 * @property string      $message Main message (translated)
 * @property string|null $hint    Secondary hint line (translated)
 * @property array|null  $action  ['label'=>..., 'url'=>..., 'options'=>...] or null
 * @property string|null $class   Extra wrapper class
 */
class EmptyStateWidget extends BaseWidget
{
    public ?string $icon = 'bi-inbox';
    public string $message = 'No data available.';
    public ?string $hint = null;
    public ?array $action = null;
    public ?string $class = null;

    public function run(): string
    {
        return $this->renderWidgetView('default', [
            'icon' => $this->icon,
            'message' => $this->message,
            'hint' => $this->hint,
            'action' => $this->action,
            'class' => $this->class,
        ]);
    }
}
