<?php

declare(strict_types=1);

namespace common\services;

use common\enums\DriverAvailability;
use common\enums\UserStatus;
use common\enums\VehicleStatus;
use common\exceptions\ServiceException;
use common\exceptions\ValidationException;
use common\models\Driver;
use common\models\DriverVehicle;
use common\models\User;
use common\models\Vehicle;
use Yii;

/**
 * Driver lifecycle plus fleet (driver <-> vehicle) assignment rules.
 *
 * At most one active vehicle may be attached to a driver, and at most one
 * active driver may be attached to a vehicle. Both invariants are checked
 * under database row locks inside a transaction.
 */
class DriverService
{
    public function create(array $data): Driver
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $user = (new UserService())->create([
                'username' => $data['username'],
                'email' => $data['email'],
                'full_name' => $data['full_name'] ?? $data['username'],
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? UserStatus::ACTIVE,
                'password' => $data['password'] ?? null,
            ], 'driver', $data['password'] ?? null);

            $driver = new Driver();
            $driver->user_id = (int) $user->id;
            $driver->license_number = $data['license_number'];
            $driver->license_expiry = ($data['license_expiry'] ?? '') ?: null;
            $driver->availability_status = ($data['availability_status'] ?? '') ?: DriverAvailability::AVAILABLE;

            if (!$driver->validate()) {
                throw ValidationException::fromModel($driver);
            }
            $driver->save(false);

            (new AuditLogService())->log('driver.create', 'driver', (int) $driver->id, null, [
                'user_id' => (int) $user->id,
                'license_number' => $driver->license_number,
            ]);

            $transaction->commit();
            return $driver;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function update(Driver $driver, array $data, ?string $password = null): Driver
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $user = $driver->user;
            if ($user === null) {
                throw new ServiceException('Driver user account is missing.');
            }

            (new UserService())->update($user, [
                'username' => $data['username'] ?? $user->username,
                'email' => $data['email'] ?? $user->email,
                'full_name' => $data['full_name'] ?? null,
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? $user->status,
            ], null, $password);

            $old = $driver->getOldAttributes();
            $driver->license_number = $data['license_number'] ?? $driver->license_number;
            $driver->license_expiry = array_key_exists('license_expiry', $data) ? ($data['license_expiry'] ?: null) : $driver->license_expiry;
            $driver->availability_status = $data['availability_status'] ?? $driver->availability_status;

            if (!$driver->validate()) {
                throw ValidationException::fromModel($driver);
            }
            $driver->save(false);

            (new AuditLogService())->log('driver.update', 'driver', (int) $driver->id, $old, $driver->getAttributes());

            $transaction->commit();
            return $driver;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function softDelete(Driver $driver): void
    {
        $activeAssignments = $driver->getDeliveryAssignments()
            ->andWhere(['unassigned_at' => null])
            ->exists();
        if ($activeAssignments) {
            throw new ServiceException('This driver has active delivery assignments. Reassign or complete them first.');
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            // Release the fleet assignment first so the vehicle becomes reusable.
            $active = DriverVehicle::find()
                ->andWhere(['driver_id' => $driver->id, 'unassigned_at' => null])
                ->one();
            if ($active !== null) {
                $this->unassignVehicle($active);
            }

            $driver->softDelete();

            $user = $driver->user;
            if ($user !== null) {
                $user->deleted_at = gmdate('Y-m-d H:i:s');
                $user->status = UserStatus::INACTIVE;
                $user->save(false, ['deleted_at', 'status', 'updated_at']);
                Yii::$app->authManager->revokeAll((string) $user->id);
            }

            (new AuditLogService())->log('driver.delete', 'driver', (int) $driver->id);
            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function assignVehicle(int $driverId, int $vehicleId): DriverVehicle
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            // Lock both sides of the relationship to prevent concurrent duplicates.
            Yii::$app->db->createCommand('SELECT id FROM {{%drivers}} WHERE id = :id FOR UPDATE', [':id' => $driverId])->queryScalar();
            Yii::$app->db->createCommand('SELECT id FROM {{%vehicles}} WHERE id = :id FOR UPDATE', [':id' => $vehicleId])->queryScalar();

            $driver = Driver::findOne(['id' => $driverId, 'deleted_at' => null]);
            $vehicle = Vehicle::findOne(['id' => $vehicleId, 'deleted_at' => null]);

            if ($driver === null) {
                throw new ServiceException('Driver not found or deleted.');
            }
            if ($vehicle === null) {
                throw new ServiceException('Vehicle not found or deleted.');
            }
            if ($driver->availability_status === DriverAvailability::OFFLINE) {
                throw new ServiceException('This driver is offline and cannot receive a vehicle.');
            }
            if (in_array($vehicle->status, [VehicleStatus::MAINTENANCE, VehicleStatus::INACTIVE], true)) {
                throw new ServiceException('This vehicle is not operational.');
            }

            $driverActive = DriverVehicle::find()
                ->andWhere(['driver_id' => $driverId, 'unassigned_at' => null])
                ->one();
            if ($driverActive !== null) {
                if ((int) $driverActive->vehicle_id === $vehicleId) {
                    $transaction->commit();
                    return $driverActive;
                }
                throw new ServiceException('This driver already has an active vehicle. Unassign it first.');
            }

            $vehicleActive = DriverVehicle::find()
                ->andWhere(['vehicle_id' => $vehicleId, 'unassigned_at' => null])
                ->one();
            if ($vehicleActive !== null) {
                throw new ServiceException('This vehicle is already assigned to another driver.');
            }

            $assignment = new DriverVehicle();
            $assignment->driver_id = $driverId;
            $assignment->vehicle_id = $vehicleId;
            $assignment->assigned_at = gmdate('Y-m-d H:i:s');
            if (!$assignment->validate()) {
                throw ValidationException::fromModel($assignment);
            }
            $assignment->save(false);

            $vehicle->status = VehicleStatus::IN_USE;
            $vehicle->save(false, ['status', 'updated_at']);

            (new AuditLogService())->log('fleet.assign', 'driver_vehicle', (int) $assignment->id, null, [
                'driver_id' => $driverId,
                'vehicle_id' => $vehicleId,
            ]);
            (new NotificationService())->notifyUser(
                (int) $driver->user_id,
                'Vehicle assigned',
                sprintf('Vehicle %s has been assigned to you.', $vehicle->plate_number),
                \common\enums\NotificationType::ASSIGNMENT,
            );

            $transaction->commit();
            return $assignment;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function unassignVehicle(DriverVehicle $assignment): void
    {
        if ($assignment->unassigned_at !== null) {
            return;
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $assignment->unassigned_at = gmdate('Y-m-d H:i:s');
            $assignment->save(false, ['unassigned_at']);

            $vehicle = $assignment->vehicle;
            if ($vehicle !== null && $vehicle->status === VehicleStatus::IN_USE) {
                $vehicle->status = VehicleStatus::AVAILABLE;
                $vehicle->save(false, ['status', 'updated_at']);
            }

            (new AuditLogService())->log('fleet.unassign', 'driver_vehicle', (int) $assignment->id, [
                'driver_id' => (int) $assignment->driver_id,
                'vehicle_id' => (int) $assignment->vehicle_id,
            ], ['unassigned_at' => $assignment->unassigned_at]);

            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function setAvailability(Driver $driver, string $status): void
    {
        if (!in_array($status, DriverAvailability::values(), true)) {
            throw new ServiceException('Invalid availability status.');
        }
        $driver->availability_status = $status;
        $driver->save(false, ['availability_status', 'updated_at']);
    }
}
