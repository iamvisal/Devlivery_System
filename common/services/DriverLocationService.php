<?php

declare(strict_types=1);

namespace common\services;

use common\exceptions\ServiceException;
use common\exceptions\ValidationException;
use common\models\Driver;
use common\models\DriverLocation;
use Yii;

/**
 * Stores GPS samples. Not a real-time stream: the map renders the latest
 * persisted sample per driver.
 */
class DriverLocationService
{
    public function record(
        Driver $driver,
        float $latitude,
        float $longitude,
        ?float $accuracy = null,
        ?float $speed = null,
        ?float $heading = null,
        ?string $recordedAt = null,
    ): DriverLocation {
        if ($latitude < -90 || $latitude > 90) {
            throw new ServiceException('Latitude must be between -90 and 90.');
        }
        if ($longitude < -180 || $longitude > 180) {
            throw new ServiceException('Longitude must be between -180 and 180.');
        }
        if ($accuracy !== null && ($accuracy < 0 || $accuracy > 100000)) {
            throw new ServiceException('Invalid accuracy value.');
        }
        if ($speed !== null && ($speed < 0 || $speed > 1000)) {
            throw new ServiceException('Invalid speed value.');
        }
        if ($heading !== null && ($heading < 0 || $heading > 360)) {
            throw new ServiceException('Invalid heading value.');
        }

        $location = new DriverLocation();
        $location->driver_id = (int) $driver->id;
        $location->latitude = number_format($latitude, 7, '.', '');
        $location->longitude = number_format($longitude, 7, '.', '');
        $location->accuracy = $accuracy !== null ? number_format($accuracy, 2, '.', '') : null;
        $location->speed = $speed !== null ? number_format($speed, 2, '.', '') : null;
        $location->heading = $heading !== null ? number_format($heading, 2, '.', '') : null;
        $location->recorded_at = $this->normaliseRecordedAt($recordedAt);

        if (!$location->validate()) {
            throw ValidationException::fromModel($location);
        }
        $location->save(false);

        return $location;
    }

    /**
     * @return array<int, array{driver: Driver, location: DriverLocation}>
     */
    public function latestByDriver(): array
    {
        $rows = (new \yii\db\Query())
            ->select(['dl.*'])
            ->from(['dl' => '{{%driver_locations}}'])
            ->innerJoin(
                ['x' => (new \yii\db\Query())
                    ->select(['driver_id', 'id' => 'MAX(id)'])
                    ->from('{{%driver_locations}}')
                    ->groupBy('driver_id')],
                'x.id = dl.id',
            )
            ->all(Yii::$app->db);

        $result = [];
        foreach ($rows as $row) {
            $driver = Driver::find()
                ->with('user.profile')
                ->andWhere(['id' => $row['driver_id'], 'deleted_at' => null])
                ->one();
            if ($driver === null) {
                continue;
            }
            $location = new DriverLocation();
            $location->setAttributes($row, false);
            $location->populateRelation('driver', $driver);
            $result[(int) $driver->id] = ['driver' => $driver, 'location' => $location];
        }
        return $result;
    }

    public function latestForDriver(Driver $driver): ?DriverLocation
    {
        return DriverLocation::find()
            ->andWhere(['driver_id' => $driver->id])
            ->orderBy(['id' => SORT_DESC])
            ->one();
    }

    /**
     * Recent track for a driver, newest first.
     */
    public function recentForDriver(Driver $driver, int $limit = 50): array
    {
        return DriverLocation::find()
            ->andWhere(['driver_id' => $driver->id])
            ->orderBy(['id' => SORT_DESC])
            ->limit($limit)
            ->all();
    }

    private function normaliseRecordedAt(?string $value): string
    {
        if ($value === null || trim($value) === '') {
            return gmdate('Y-m-d H:i:s');
        }
        try {
            $date = new \DateTime($value);
            $date->setTimezone(new \DateTimeZone('UTC'));
            return $date->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            throw new ServiceException('Invalid recorded time.');
        }
    }
}
