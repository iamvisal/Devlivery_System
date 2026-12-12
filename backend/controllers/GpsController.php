<?php
declare(strict_types=1);

namespace backend\controllers;

use common\enums\DriverAvailability;
use common\models\Driver;
use common\models\DriverVehicle;
use common\services\DriverLocationService;
use Yii;
use yii\helpers\Url;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class GpsController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['allow' => true, 'roles' => ['gps.view']],
        ];
    }

    public function actionIndex(): string
    {
        $this->title = 'GPS Location Map';
        $this->params['breadcrumbs'][] = 'GPS map';

        $locations = (new DriverLocationService())->latestByDriver();

        $activeFleet = DriverVehicle::find()
            ->with(['driver', 'vehicle'])
            ->andWhere(['unassigned_at' => null])
            ->all();
        $vehicleByDriver = [];
        foreach ($activeFleet as $row) {
            $vehicleByDriver[(int) $row->driver_id] = $row->vehicle?->plate_number;
        }

        $drivers = Driver::findActive()->orderBy(['id' => SORT_ASC])->all();

        $initialMarkers = [];
        foreach ($locations as $driverId => $row) {
            $initialMarkers[] = $this->buildMarker($row['driver'], $row['location'], $vehicleByDriver[$driverId] ?? null);
        }

        $driverRows = [];
        foreach ($drivers as $driver) {
            $driverRows[] = $this->buildDriverRow($driver, $vehicleByDriver[(int) $driver->id] ?? null);
        }

        return $this->render('index', [
            'locations' => $locations,
            'vehicleByDriver' => $vehicleByDriver,
            'drivers' => $drivers,
            'initialMarkers' => $initialMarkers,
            'driverRows' => $driverRows,
        ]);
    }

    public function actionData(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $locations = (new DriverLocationService())->latestByDriver();
        $activeFleet = DriverVehicle::find()
            ->with('vehicle')
            ->andWhere(['unassigned_at' => null])
            ->all();
        $vehicleByDriver = [];
        foreach ($activeFleet as $row) {
            $vehicleByDriver[(int) $row->driver_id] = $row->vehicle?->plate_number;
        }

        $markers = [];
        foreach ($locations as $driverId => $row) {
            $markers[] = $this->buildMarker($row['driver'], $row['location'], $vehicleByDriver[$driverId] ?? null);
        }

        return ['markers' => $markers, 'generated_at' => gmdate('c')];
    }

    public function actionTrack(int $driver_id): string
    {
        $driver = Driver::find()->with('user.profile')->andWhere(['id' => $driver_id, 'deleted_at' => null])->one();
        if ($driver === null) {
            throw new NotFoundHttpException('Driver not found.');
        }

        $this->title = 'Track: ' . $driver->getDisplayName();
        $this->params['breadcrumbs'][] = ['label' => 'GPS map', 'url' => ['index']];
        $this->params['breadcrumbs'][] = $driver->getDisplayName();

        $samples = (new DriverLocationService())->recentForDriver($driver, 100);

        $activeFleet = DriverVehicle::find()
            ->with('vehicle')
            ->andWhere(['driver_id' => $driver->id, 'unassigned_at' => null])
            ->one();

        return $this->render('track', [
            'driver' => $driver,
            'samples' => $samples,
            'vehicle' => $activeFleet?->vehicle,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildMarker(Driver $driver, \common\models\DriverLocation $location, ?string $plate): array
    {
        $lat = (float) $location->latitude;
        $lng = (float) $location->longitude;
        $name = $driver->getDisplayName();
        $availability = (string) $driver->availability_status;
        $labels = DriverAvailability::labels();

        return [
            'driver_id' => (int) $driver->id,
            'name' => $name,
            'initial' => $this->initial($name),
            'avatar_url' => $this->safeAvatarUrl($driver->user?->profile?->avatar ?? null),
            'plate' => $plate,
            'latitude' => $lat,
            'longitude' => $lng,
            'coordinates' => $this->formatCoordinates($lat, $lng),
            'accuracy' => $location->accuracy !== null ? (float) $location->accuracy : null,
            'speed' => $location->speed !== null ? (float) $location->speed : null,
            'heading' => $location->heading !== null ? (float) $location->heading : null,
            'availability' => $availability,
            'availability_label' => $labels[$availability] ?? $availability,
            'recorded_at' => $location->recorded_at,
            'recorded_display' => Yii::$app->formatter->asDatetime($location->recorded_at),
            'track_url' => Url::to(['track', 'driver_id' => $driver->id]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDriverRow(Driver $driver, ?string $plate): array
    {
        $name = $driver->getDisplayName();
        $availability = (string) $driver->availability_status;
        $labels = DriverAvailability::labels();

        return [
            'driver_id' => (int) $driver->id,
            'name' => $name,
            'initial' => $this->initial($name),
            'avatar_url' => $this->safeAvatarUrl($driver->user?->profile?->avatar ?? null),
            'plate' => $plate,
            'availability' => $availability,
            'availability_label' => $labels[$availability] ?? $availability,
            'track_url' => Url::to(['track', 'driver_id' => $driver->id]),
        ];
    }

    private function initial(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return '?';
        }
        if (function_exists('mb_substr')) {
            return mb_strtoupper(mb_substr($name, 0, 1));
        }
        return strtoupper(substr($name, 0, 1));
    }

    private function safeAvatarUrl(?string $avatar): ?string
    {
        $avatar = trim((string) $avatar);
        if ($avatar === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $avatar) === 1) {
            return $avatar;
        }
        // Only allow local web-relative paths (no directory traversal).
        if (str_starts_with($avatar, '/') && !str_contains($avatar, '..') && !str_contains($avatar, '\\')) {
            return Url::to($avatar);
        }
        return null;
    }

    private function formatCoordinates(float $lat, float $lng): string
    {
        return number_format($lat, 6, '.', '') . ', ' . number_format($lng, 6, '.', '');
    }
}



