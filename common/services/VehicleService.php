<?php

declare(strict_types=1);

namespace common\services;

use common\exceptions\ServiceException;
use common\exceptions\ValidationException;
use common\models\Vehicle;
use Yii;

class VehicleService
{
    public function create(array $data): Vehicle
    {
        $vehicle = new Vehicle();
        $vehicle->load($data, '');
        if (!$vehicle->validate()) {
            throw ValidationException::fromModel($vehicle);
        }
        $vehicle->save(false);
        (new AuditLogService())->log('vehicle.create', 'vehicle', (int) $vehicle->id, null, $vehicle->getAttributes());
        return $vehicle;
    }

    public function update(Vehicle $vehicle, array $data): Vehicle
    {
        $old = $vehicle->getOldAttributes();
        $vehicle->load($data, '');
        if (!$vehicle->validate()) {
            throw ValidationException::fromModel($vehicle);
        }
        $vehicle->save(false);
        (new AuditLogService())->log('vehicle.update', 'vehicle', (int) $vehicle->id, $old, $vehicle->getAttributes());
        return $vehicle;
    }

    public function softDelete(Vehicle $vehicle): void
    {
        if ($vehicle->getActiveDriverVehicle()->exists()) {
            throw new ServiceException('Unassign this vehicle from its driver before deleting it.');
        }
        $vehicle->softDelete();
        (new AuditLogService())->log('vehicle.delete', 'vehicle', (int) $vehicle->id);
    }
}
