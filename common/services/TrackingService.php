<?php

declare(strict_types=1);

namespace common\services;

use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\Driver;
use common\models\DriverLocation;
use common\models\DriverLocationSession;
use common\models\Order;
use Yii;
use yii\base\InvalidCallException;

/**
 * Live GPS tracking (Step 5).
 *
 * Ingests driver location fixes into `driver_locations` (with the server
 * `received_at` stamp) and pushes JSON events to the lightweight WebSocket
 * broadcast server (`websocket/server`), which relays them to the
 * dispatcher live map and to the public tracking pages.
 *
 * Pushes are fire-and-forget: the WebSocket server is an optional
 * development-time component, so a missing/unreachable server can never
 * break an API or web request.
 */
class TrackingService
{
    /**
     * Store one driver location fix.
     *
     * Expects (all optional except latitude/longitude):
     *   latitude, longitude  device coordinates (WGS-84)
     *   accuracy             meters (float)
     *   speed_kmh            km/h (float; or `speed` in m/s — converted)
     *   heading              degrees 0-359
     *   battery_level        0-100
     *   recorded_at          ISO-8601 device timestamp (UTC; falls back to now)
     *
     * @return DriverLocation the stored row
     */
    public function reportLocation(Driver $driver, array $payload): DriverLocation
    {
        $latitude = $payload['latitude'] ?? null;
        $longitude = $payload['longitude'] ?? null;
        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            throw new InvalidCallException('Latitude and longitude are required numeric values.');
        }
        if ((float) $latitude < -90 || (float) $latitude > 90 || (float) $longitude < -180 || (float) $longitude > 180) {
            throw new InvalidCallException('Coordinates are out of range (WGS-84: lat -90..90, lng -180..180).');
        }

        $accuracy = $this->optNumber($payload['accuracy'] ?? null);
        $speed = $this->optNumber($payload['speed_kmh'] ?? $payload['speed'] ?? null);
        $heading = $this->optInt($payload['heading'] ?? null, 0, 359);
        $battery = $this->optInt($payload['battery_level'] ?? null, 0, 100);

        // Lazily open (or reuse) the driver's open GPS session.
        $session = DriverLocationSession::find()
            ->where(['driver_id' => $driver->id, 'ended_at' => null])
            ->one();
        if ($session === null) {
            $session = new DriverLocationSession();
            $session->driver_id = $driver->id;
            $session->device_id = $payload['device_id'] ?? 'web-browser';
            $session->started_at = $this->utcNow();
            if (!$session->save(false)) {
                throw new InvalidCallException('Could not open GPS session: ' . json_encode($session->getErrors()));
            }
        }

        $row = new DriverLocation();
        $row->driver_id = $driver->id;
        $row->session_id = (int) $session->id;
        $row->latitude = (float) $latitude;
        $row->longitude = (float) $longitude;
        $row->accuracy = $accuracy;
        $row->speed_kmh = $speed;
        $row->heading = $heading;
        $row->battery_level = $battery;
        $row->recorded_at = $this->parseRecordedAt($payload['recorded_at'] ?? null);
        $row->received_at = $this->utcNow();
        if (!$row->save(false)) {
            throw new InvalidCallException('Location save failed: ' . json_encode($row->getErrors()));
        }

        $this->broadcastLocation($row, $driver);

        return $row;
    }

    /**
     * The driver's most recent fix, or null.
     */
    public function latestLocation(int $driverId): ?DriverLocation
    {
        return DriverLocation::find()
            ->where(['driver_id' => $driverId])
            ->orderBy(['received_at' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(1)
            ->one();
    }

    /**
     * Seconds since the driver's last fix (null when no fix at all).
     */
    public function secondsSinceLastFix(int $driverId): ?int
    {
        $loc = $this->latestLocation($driverId);
        if ($loc === null || $loc->received_at === null) {
            return null;
        }

        return time() - $this->utcStringToEpoch((string) $loc->received_at);
    }

    /**
     * Build + push the `driver-location` event for a stored fix.
     */
    public function broadcastLocation(DriverLocation $location, Driver $driver): void
    {
        $assignment = DeliveryAssignment::find()
            ->where(['driver_id' => $driver->id, 'status' => DeliveryAssignment::STATUS_ACTIVE])
            ->one();

        $delivery = $assignment !== null ? Delivery::findOne($assignment->delivery_id) : null;

        $this->pushEvent([
            'type' => 'driver-location',
            'driver_id' => (int) $driver->id,
            'driver_code' => $driver->driver_code,
            'delivery_code' => $delivery !== null ? $delivery->delivery_code : null,
            'tracking_number' => $delivery !== null ? $delivery->order?->tracking_number : null,
            'location' => [
                'id' => (int) $location->id,
                'latitude' => (float) $location->latitude,
                'longitude' => (float) $location->longitude,
                'accuracy' => $location->accuracy !== null ? (float) $location->accuracy : null,
                'speed_kmh' => $location->speed_kmh !== null ? (float) $location->speed_kmh : null,
                'heading' => $location->heading !== null ? (int) $location->heading : null,
                'recorded_at' => (string) $location->recorded_at,
                'received_at' => (string) $location->received_at,
            ],
        ]);
    }

    /**
     * Build + push a `delivery-status` event after a transition.
     */
    public function broadcastDelivery(Delivery $delivery): void
    {
        $status = (int) $delivery->status;

        $assignment = DeliveryAssignment::find()
            ->where(['delivery_id' => $delivery->id, 'status' => DeliveryAssignment::STATUS_ACTIVE])
            ->one();
        $driver = $assignment !== null ? Driver::findOne($assignment->driver_id) : null;

        $this->pushEvent([
            'type' => 'delivery-status',
            'delivery_id' => (int) $delivery->id,
            'delivery_code' => $delivery->delivery_code,
            'tracking_number' => $delivery->order?->tracking_number,
            'order_number' => $delivery->order?->order_number,
            'status' => $status,
            'status_label' => Delivery::STATUS_MAP[$status] ?? '?',
            'driver_code' => $driver !== null ? $driver->driver_code : null,
            'at' => $this->utcNow(),
        ]);
    }

    /**
     * Fire-and-forget push of one event to the WebSocket ingest endpoint.
     *
     * Returns true when the server acknowledged the event. A missing or
     * unreachable server simply returns false — never throws.
     */
    public function pushEvent(array $event): bool
    {
        $url = (string) (Yii::$app->params['tracking']['wsIngestUrl'] ?? '');
        if ($url === '') {
            return false;
        }

        try {
            $headers = ['Content-Type: application/json'];
            $secret = (string) (Yii::$app->params['tracking']['wsSecret'] ?? '');
            if ($secret !== '') {
                $headers[] = 'X-WS-Secret: ' . $secret;
            }

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode(['event' => $event], JSON_THROW_ON_ERROR),
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT_MS => 300,
                CURLOPT_TIMEOUT_MS => 800,
            ]);
            $response = curl_exec($ch);
            $ok = curl_getinfo($ch, CURLINFO_HTTP_CODE) === 202 || curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200;
            curl_close($ch);

            return $ok && $response !== false;
        } catch (\Throwable $e) {
            return false;
        }
    }

    // ------------------------------------------------------------------

    private function optNumber($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            throw new InvalidCallException('A numeric field is not numeric.');
        }

        return (float) $value;
    }

    private function optInt($value, int $min, int $max): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            throw new InvalidCallException('An integer field is not numeric.');
        }
        $int = (int) $value;
        // Compare as floats so e.g. 90 (int) and 90.0 (float) both pass,
        // but 90.5 fails.
        if ((float) $int !== (float) $value) {
            throw new InvalidCallException('An integer field is not an integer.');
        }
        if ($int < $min || $int > $max) {
            throw new InvalidCallException('Integer field out of range ' . $min . '-' . $max . '.');
        }

        return $int;
    }

    /**
     * `recorded_at` as UTC 'Y-m-d H:i:s'. Accepts ISO-8601 (with or without
     * offset) or a plain UTC datetime; falls back to the server clock.
     */
    private function parseRecordedAt(?string $value): string
    {
        if ($value === null || $value === '') {
            return $this->utcNow();
        }

        try {
            $dt = new \DateTimeImmutable($value);
        } catch (\Throwable $e) {
            // not a parseable timestamp: fall back to server UTC clock
            return $this->utcNow();
        }

        return $dt->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    private function utcNow(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    /**
     * Epoch seconds of a UTC 'Y-m-d H:i:s' string (the DB stores UTC).
     */
    private function utcStringToEpoch(string $utc): int
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $utc, new \DateTimeZone('UTC'));

        return $dt === null ? time() : $dt->getTimestamp();
    }
}
