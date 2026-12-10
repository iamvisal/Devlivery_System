<?php

declare(strict_types=1);

namespace common\services;

use common\models\DeliveryZone;
use common\models\PricingRule;
use Yii;
use yii\base\Component;
use yii\base\InvalidConfigException;

/**
 * Pricing engine for delivery fee calculation.
 *
 * Formula:
 *   Base Fee + (Distance × Per-KM Rate) + Weight Fee + Zone Surcharge
 *
 * Rules are loaded from `{{%pricing_rules}}`, filtered by zone, active flag,
 * currency and validity window. Each rule type contributes:
 *
 *   - `base_fee`  → fixed amount added once
 *   - `per_km`    → rate × distance_km
 *   - `time`      → rate × duration_hours (optional, defaults to 0)
 *   - `volume`    → rate × weight_kg (treated as weight fee)
 */
class PricingService extends Component
{
    /**
     * @var float|null distance in kilometres. Required for `per_km` calculation.
     */
    public ?float $distanceKm = null;

    /**
     * @var float|null weight in kilograms. Required for `volume` (weight) calculation.
     */
    public ?float $weightKg = null;

    /**
     * @var float|null duration in hours. Required for `time` calculation.
     */
    public ?float $durationHours = null;

    /**
     * Calculate the delivery price for a zone.
     *
     * @param int $zoneId Delivery zone ID
     * @param string $currency Currency code (USD or KHR)
     * @return array ['breakdown' => [...], 'total' => float, 'currency' => string]
     * @throws InvalidConfigException when no active rules exist for the zone
     */
    public function calculate(int $zoneId, string $currency = 'USD'): array
    {
        $zone = DeliveryZone::findOne($zoneId);
        if ($zone === null) {
            throw new InvalidConfigException("Delivery zone #{$zoneId} not found.");
        }

        $currency = $currency === '' ? $zone->currency : $currency;

        $rules = PricingRule::find()
            ->andWhere(['zone_id' => $zoneId, 'is_active' => PricingRule::IS_ACTIVE, 'currency' => $currency])
            ->all();

        if (empty($rules)) {
            throw new InvalidConfigException(
                "No active pricing rules found for zone #{$zoneId} in currency {$currency}."
            );
        }

        $breakdown = [];
        $total = 0.0;

        foreach ($rules as $rule) {
            $rate = (float) $rule->rate;
            $amount = 0.0;
            $label = $rule->rule_type;

            switch ($rule->rule_type) {
                case PricingRule::TYPE_BASE_FEE:
                    $amount = $rate;
                    $label = 'Base fee';
                    break;

                case PricingRule::TYPE_PER_KM:
                    if ($this->distanceKm === null) {
                        throw new InvalidConfigException('distanceKm is required for per_km pricing rules.');
                    }
                    $amount = $rate * (float) $this->distanceKm;
                    $label = "Per-km fee ({$this->distanceKm} km × " . number_format($rate, 2) . '/km)';
                    break;

                case PricingRule::TYPE_TIME:
                    if ($this->durationHours === null) {
                        throw new InvalidConfigException('durationHours is required for time-based pricing rules.');
                    }
                    $amount = $rate * (float) $this->durationHours;
                    $label = "Time fee ({$this->durationHours} h × " . number_format($rate, 2) . '/h)';
                    break;

                case PricingRule::TYPE_VOLUME:
                    if ($this->weightKg === null) {
                        throw new InvalidConfigException('weightKg is required for volume/weight pricing rules.');
                    }
                    $amount = $rate * (float) $this->weightKg;
                    $label = "Weight fee ({$this->weightKg} kg × " . number_format($rate, 2) . '/kg)';
                    break;

                default:
                    continue 2;
            }

            // Apply min/max clamping when both bounds are present.
            if ($rule->min_value !== null && $amount < (float) $rule->min_value) {
                $amount = (float) $rule->min_value;
                $label .= ' (min applied)';
            }
            if ($rule->max_value !== null && $amount > (float) $rule->max_value) {
                $amount = (float) $rule->max_value;
                $label .= ' (max applied)';
            }

            $breakdown[] = [
                'rule_type' => $rule->rule_type,
                'label' => $label,
                'rate' => $rate,
                'amount' => round($amount, 2),
            ];
            $total += $amount;
        }

        return [
            'breakdown' => $breakdown,
            'total' => round($total, 2),
            'currency' => $currency,
            'zone_id' => $zoneId,
            'zone_code' => $zone->zone_code,
            'zone_name' => $zone->name,
        ];
    }

    /**
     * Convenience wrapper: calculate price and return only the total.
     */
    public function total(int $zoneId, string $currency = 'USD'): float
    {
        return $this->calculate($zoneId, $currency)['total'];
    }
}
