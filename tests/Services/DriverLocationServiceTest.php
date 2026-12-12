<?php

declare(strict_types=1);

namespace app\tests\Services;

use Codeception\Test\Unit;
use common\enums\DriverAvailability;
use common\exceptions\ServiceException;
use common\services\DriverLocationService;
use common\services\DriverService;

final class DriverLocationServiceTest extends Unit
{
    public function testRecordValidationAndLatestRetrieval(): void
    {
        $suffix = bin2hex(random_bytes(3));
        $driver = (new DriverService())->create([
            'username' => 'gps_drv_' . $suffix,
            'email' => 'gps_drv_' . $suffix . '@example.com',
            'full_name' => 'GPS Driver',
            'password' => 'Secret@123',
            'license_number' => 'GPS-' . $suffix,
            'availability_status' => DriverAvailability::AVAILABLE,
        ]);

        $svc = new DriverLocationService();

        // Invalid coordinates rejected
        foreach ([
            [90.1, 104.9],
            [-90.1, 104.9],
            [11.5, 180.1],
            [11.5, -180.1],
        ] as [$lat, $lng]) {
            try {
                $svc->record($driver, $lat, $lng);
                self::fail("Expected validation failure for ({$lat}, {$lng})");
            } catch (ServiceException $e) {
                self::assertNotEmpty($e->getMessage());
            }
        }

        $loc1 = $svc->record($driver, 11.5500000, 104.9200000, 10.0, 20.5, 90.0);
        $loc2 = $svc->record($driver, 11.5600000, 104.9300000, 5.0, 30.0, 180.0);

        $latest = $svc->latestForDriver($driver);
        self::assertNotNull($latest);
        self::assertSame((int) $loc2->id, (int) $latest->id);
        self::assertSame('11.5600000', $latest->latitude);

        $recent = $svc->recentForDriver($driver, 10);
        self::assertCount(2, $recent);
        self::assertSame((int) $loc2->id, (int) $recent[0]->id);
        self::assertSame((int) $loc1->id, (int) $recent[1]->id);

        $byDriver = $svc->latestByDriver();
        self::assertArrayHasKey((int) $driver->id, $byDriver);
        self::assertSame((int) $loc2->id, (int) $byDriver[(int) $driver->id]['location']->id);
    }
}
