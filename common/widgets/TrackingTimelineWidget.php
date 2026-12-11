<?php

declare(strict_types=1);

namespace common\widgets;

use common\models\Delivery;
use Yii;
use yii\helpers\Html;

/**
 * TrackingTimelineWidget — reusable delivery status timeline used in
 * Customer tracking, Admin order details and Driver job details.
 *
 * Steps are an array of:
 *   ['label' => '...', 'at' => '2026-12-11 10:00' | unix int, 'status' => Delivery::STATUS_*]
 *
 * All past steps render as "done"; the final step renders as "current"
 * (or "failed" when the delivery reached a failed/cancelled state).
 *
 * @property array       $steps      Timeline steps (label, at, optional status)
 * @property string|null $title      Optional section title override
 * @property string      $titleLabel Translated title when no $title given
 */
class TrackingTimelineWidget extends BaseWidget
{
    public array $steps = [];
    public ?string $title = null;
    public string $titleLabel = 'Status Timeline';
    /** Set false to skip the section heading (when the parent card already has one). */
    public bool $showTitle = true;

    public function run(): string
    {
        if (empty($this->steps)) {
            return '';
        }

        $title = $this->title ?? Yii::t('app', $this->titleLabel);
        $lastIdx = array_key_last($this->steps);
        $items = [];

        foreach ($this->steps as $idx => $step) {
            $isLast = $idx === $lastIdx;
            $phase = $isLast ? $this->finalPhase((int) ($step['status'] ?? 0)) : 'done';
            $icon = match ($phase) {
                'current' => 'bi-play-circle',
                'failed' => 'bi-exclamation-circle',
                default => 'bi-check2-circle',
            };

            $at = $this->formatAt($step['at'] ?? null);

            $items[] = [
                'phase' => $phase,
                'icon' => $icon,
                'label' => (string) ($step['label'] ?? ''),
                'at' => $at,
            ];
        }

        return $this->renderWidgetView('default', [
            'title' => $title,
            'items' => $items,
        ]);
    }

    /**
     * The final step's visual phase based on the delivery's terminal status.
     */
    private function finalPhase(int $status): string
    {
        return match (true) {
            in_array($status, [Delivery::STATUS_FAILED, Delivery::STATUS_CANCELLED], true) => 'failed',
            in_array($status, [Delivery::STATUS_RETURNED], true) => 'failed',
            in_array($status, [Delivery::STATUS_DELIVERED], true) => 'done',
            default => 'current',
        };
    }

    /**
     * Normalize a step timestamp for display (unix int or 'Y-m-d H:i:s'
     * UTC string both accepted by the formatter).
     */
    private function formatAt($at): string
    {
        if ($at === null || $at === '') {
            return '';
        }
        try {
            return Html::encode(Yii::$app->formatter->asDatetime($at));
        } catch (\Exception $e) {
            return Html::encode((string) $at);
        }
    }

    /**
     * Build timeline steps from a Delivery model's status history, ending
     * with the current status (no duplicate when history already has it).
     */
    public static function fromDelivery(Delivery $delivery): array
    {
        $steps = [];
        foreach ($delivery->statusHistory as $h) {
            $steps[] = [
                'label' => Delivery::STATUS_MAP[$h->new_status] ?? (string) $h->new_status,
                'at' => $h->changed_at ?: $h->created_at,
                'status' => (int) $h->new_status,
            ];
        }

        $current = (int) $delivery->status;
        $lastStatus = $steps !== [] ? (int) end($steps)['status'] : null;
        if ($lastStatus !== $current) {
            $steps[] = [
                'label' => Delivery::STATUS_MAP[$current] ?? (string) $current,
                'at' => $delivery->updated_at ?? $delivery->created_at ?? null,
                'status' => $current,
            ];
        }

        return $steps;
    }
}
