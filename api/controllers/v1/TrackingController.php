<?php

declare(strict_types=1);

namespace api\controllers\v1;

use api\components\BearerTokenAuth;
use common\services\TrackingService;
use Yii;
use yii\base\InvalidCallException;
use yii\rest\Controller;
use yii\web\BadRequestHttpException;

/**
 * API v1 GPS ingestion (Step 5).
 *
 * All actions require a bearer token whose user holds an active driver
 * profile — the driver can only ever report its own location.
 *
 *   POST /api/v1/tracking/location
 *        {latitude, longitude, accuracy?, speed_kmh?, heading?, battery_level?,
 *         recorded_at?, device_id?}
 *   GET  /api/v1/tracking/latest   the driver's most recent stored fix
 */
class TrackingController extends Controller
{
    use BearerTokenAuth;

    /**
     * Store one GPS fix for the authenticated driver and push it to the
     * live-tracking WebSocket server.
     */
    public function actionLocation(): array
    {
        $driver = $this->requireDriver();
        $body = (array) Yii::$app->request->bodyParams;

        try {
            $location = Yii::createObject(TrackingService::class)->reportLocation($driver, $body);
        } catch (InvalidCallException $e) {
            throw new BadRequestHttpException($e->getMessage());
        }

        return [
            'ok' => true,
            'location_id' => (int) $location->id,
            'session_id' => $location->session_id !== null ? (int) $location->session_id : null,
            'received_at' => (string) $location->received_at,
        ];
    }

    /**
     * The driver's most recent stored fix (null until the first report).
     */
    public function actionLatest(): array
    {
        $driver = $this->requireDriver();
        $location = Yii::createObject(TrackingService::class)->latestLocation((int) $driver->id);
        if ($location === null) {
            return ['ok' => true, 'location' => null];
        }

        return [
            'ok' => true,
            'location' => [
                'id' => (int) $location->id,
                'latitude' => (float) $location->latitude,
                'longitude' => (float) $location->longitude,
                'accuracy' => $location->accuracy !== null ? (float) $location->accuracy : null,
                'speed_kmh' => $location->speed_kmh !== null ? (float) $location->speed_kmh : null,
                'heading' => $location->heading !== null ? (int) $location->heading : null,
                'battery_level' => $location->battery_level !== null ? (int) $location->battery_level : null,
                'recorded_at' => (string) $location->recorded_at,
                'received_at' => (string) $location->received_at,
            ],
        ];
    }
}
