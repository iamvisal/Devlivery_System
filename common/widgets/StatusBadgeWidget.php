<?php

declare(strict_types=1);

namespace common\widgets;

use common\models\Delivery;
use common\models\Order;
use Yii;
use yii\helpers\Html;

/**
 * StatusBadgeWidget — single source of truth for all 13 delivery statuses.
 *
 * Renders a consistent Bootstrap-5-flavored badge (.kd-status) with an icon
 * and Yii::t('app', ...) label for every delivery status, in every portal.
 *
 * Example:
 *   echo StatusBadgeWidget::widget(['status' => Delivery::STATUS_IN_TRANSIT]);
 *
 * @property int|string|null $status   Delivery status int (10..130) or raw value
 * @property string|null     $size    'sm' | null (badge padding)
 * @property bool            $dot     Whether to show the colored status dot
 * @property string|null     $label   Override the translated label
 * @property array           $htmlOptions  Extra HTML attributes for the <span>
 */
class StatusBadgeWidget extends BaseWidget
{
    public $status = null;
    public ?string $size = null;
    public bool $dot = true;
    public ?string $label = null;
    public array $htmlOptions = [];

    public function run(): string
    {
        $status = (int) ($this->status ?? 0);
        return $this->renderWidgetView('default', [
            'meta' => self::meta($status),
            'dot' => $this->dot,
            'size' => $this->size,
            'label' => $this->label,
            'htmlOptions' => $this->htmlOptions,
        ]);
    }

    /**
     * Resolve the display metadata for a single delivery status.
     * Single source of truth: one CSS class + icon + translated label per status.
     */
    public static function meta(int $status): array
    {
        return [
            Delivery::STATUS_PENDING => [
                'class' => 'kd-status-pending',
                'icon' => 'bi-clock',
                'label' => Yii::t('app', 'Pending'),
            ],
            Delivery::STATUS_CONFIRMED => [
                'class' => 'kd-status-confirmed',
                'icon' => 'bi-check-circle',
                'label' => Yii::t('app', 'Confirmed'),
            ],
            Delivery::STATUS_READY_FOR_DISPATCH => [
                'class' => 'kd-status-ready_for_dispatch',
                'icon' => 'bi-box-arrow-up',
                'label' => Yii::t('app', 'Ready for dispatch'),
            ],
            Delivery::STATUS_ASSIGNED => [
                'class' => 'kd-status-assigned',
                'icon' => 'bi-person-check',
                'label' => Yii::t('app', 'Assigned'),
            ],
            Delivery::STATUS_ACCEPTED => [
                'class' => 'kd-status-accepted',
                'icon' => 'bi-hand-thumbs-up',
                'label' => Yii::t('app', 'Accepted'),
            ],
            Delivery::STATUS_GOING_TO_PICKUP => [
                'class' => 'kd-status-going_to_pickup',
                'icon' => 'bi-truck',
                'label' => Yii::t('app', 'Going to pickup'),
            ],
            Delivery::STATUS_PICKED_UP => [
                'class' => 'kd-status-picked_up',
                'icon' => 'bi-box',
                'label' => Yii::t('app', 'Picked up'),
            ],
            Delivery::STATUS_IN_TRANSIT => [
                'class' => 'kd-status-in_transit',
                'icon' => 'bi-truck',
                'label' => Yii::t('app', 'In transit'),
            ],
            Delivery::STATUS_ARRIVED => [
                'class' => 'kd-status-arrived',
                'icon' => 'bi-geo-alt',
                'label' => Yii::t('app', 'Arrived'),
            ],
            Delivery::STATUS_DELIVERED => [
                'class' => 'kd-status-delivered',
                'icon' => 'bi-check2-circle',
                'label' => Yii::t('app', 'Delivered'),
            ],
            Delivery::STATUS_FAILED => [
                'class' => 'kd-status-failed',
                'icon' => 'bi-exclamation-octagon',
                'label' => Yii::t('app', 'Failed'),
            ],
            Delivery::STATUS_RETURNED => [
                'class' => 'kd-status-returned',
                'icon' => 'bi-arrow-counterclockwise',
                'label' => Yii::t('app', 'Returned'),
            ],
            Delivery::STATUS_CANCELLED => [
                'class' => 'kd-status-cancelled',
                'icon' => 'bi-x-circle',
                'label' => Yii::t('app', 'Cancelled'),
            ],
        ][$status] ?? [
            'class' => 'kd-status-pending',
            'icon' => 'bi-question',
            'label' => Yii::t('app', 'Unknown'),
        ];
    }

    /**
     * Resolve a Bootstrap 5 contextual badge class (bg-*) for legacy badge
     * usage where a color-only pill is wanted (admin tables, grids).
     */
    public static function badgeClass(int $status): string
    {
        return match ($status) {
            Delivery::STATUS_DELIVERED => 'bg-success',
            Delivery::STATUS_FAILED, Delivery::STATUS_RETURNED, Delivery::STATUS_CANCELLED => 'bg-danger',
            Delivery::STATUS_ACCEPTED, Delivery::STATUS_GOING_TO_PICKUP, Delivery::STATUS_PICKED_UP,
            Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED => 'bg-info',
            Delivery::STATUS_ASSIGNED => 'bg-primary',
            Delivery::STATUS_READY_FOR_DISPATCH => 'bg-warning text-dark',
            Delivery::STATUS_CONFIRMED => 'bg-info',
            default => 'bg-secondary',
        };
    }

    /**
     * Resolve a Bootstrap 5 `text-bg-*` class for ORDER statuses (the
     * 9-value order lifecycle) so customer views render order badges
     * identically across every portal.
     */
    public static function orderStatusClass(int $status): string
    {
        return match ($status) {
            Order::STATUS_DELIVERED => 'text-bg-success',
            Order::STATUS_CANCELLED, Order::STATUS_FAILED, Order::STATUS_RETURNED => 'text-bg-danger',
            Order::STATUS_OUT_FOR_DELIVERY, Order::STATUS_READY => 'text-bg-primary',
            Order::STATUS_CONFIRMED, Order::STATUS_PREPARING => 'text-bg-info',
            default => 'text-bg-secondary',
        };
    }
}
