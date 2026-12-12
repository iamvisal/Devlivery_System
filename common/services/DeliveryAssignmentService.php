<?php

declare(strict_types=1);

namespace common\services;

use common\enums\DeliveryStatus;
use common\enums\DriverAvailability;
use common\enums\VehicleStatus;
use common\exceptions\ServiceException;
use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\Driver;
use common\models\DriverVehicle;
use common\models\Vehicle;
use Yii;

/**
 * Assigns a driver + vehicle to a delivery.
 *
 * Concurrency rules are enforced under row locks. A driver may only be
 * assigned a vehicle through the fleet assignment page, and the chosen
 * vehicle must be that driver's active vehicle.
 */
class DeliveryAssignmentService
{
    public function assign(Delivery $delivery, int $driverId, int $vehicleId, int $actorId): DeliveryAssignment
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            Yii::$app->db->createCommand('SELECT id FROM {{%deliveries}} WHERE id = :id FOR UPDATE', [':id' => $delivery->id])->queryScalar();
            Yii::$app->db->createCommand('SELECT id FROM {{%drivers}} WHERE id = :id FOR UPDATE', [':id' => $driverId])->queryScalar();
            Yii::$app->db->createCommand('SELECT id FROM {{%vehicles}} WHERE id = :id FOR UPDATE', [':id' => $vehicleId])->queryScalar();

            // Re-read under lock.
            $delivery = Delivery::findOne((int) $delivery->id);
            $driver = Driver::findOne(['id' => $driverId, 'deleted_at' => null]);
            $vehicle = Vehicle::findOne(['id' => $vehicleId, 'deleted_at' => null]);

            if ($delivery === null || $driver === null || $vehicle === null) {
                throw new ServiceException('Delivery, driver or vehicle no longer exists.');
            }
            if (!in_array($delivery->status, [DeliveryStatus::PENDING, DeliveryStatus::FAILED, DeliveryStatus::ASSIGNED], true)) {
                throw new ServiceException('This delivery can no longer be assigned.');
            }
            if ($delivery->order === null) {
                throw new ServiceException('The delivery has no order.');
            }
            if (in_array($delivery->order->status, [\common\enums\OrderStatus::COMPLETED, \common\enums\OrderStatus::CANCELLED], true)) {
                throw new ServiceException('The related order is closed.');
            }
            if ($driver->availability_status === DriverAvailability::OFFLINE) {
                throw new ServiceException('The selected driver is offline.');
            }
            if (in_array($vehicle->status, [VehicleStatus::MAINTENANCE, VehicleStatus::INACTIVE], true)) {
                throw new ServiceException('The selected vehicle is not operational.');
            }

            $fleet = DriverVehicle::find()
                ->andWhere([
                    'driver_id' => $driverId,
                    'vehicle_id' => $vehicleId,
                    'unassigned_at' => null,
                ])
                ->one();
            if ($fleet === null) {
                throw new ServiceException('Assign this vehicle to the driver on the Driver-Vehicle page first.');
            }

            // Close any previous active assignment for this delivery (reassignment/retry).
            DeliveryAssignment::updateAll(
                ['unassigned_at' => gmdate('Y-m-d H:i:s')],
                ['delivery_id' => $delivery->id, 'unassigned_at' => null],
            );

            $assignment = new DeliveryAssignment();
            $assignment->delivery_id = (int) $delivery->id;
            $assignment->driver_id = $driverId;
            $assignment->vehicle_id = $vehicleId;
            $assignment->assigned_by = $actorId;
            $assignment->assigned_at = gmdate('Y-m-d H:i:s');
            $assignment->save(false);

            (new DeliveryService())->markAssigned($delivery, $actorId);
            (new OrderService())->advanceToDispatched($delivery->order, $actorId);

            $driver->availability_status = DriverAvailability::ON_DELIVERY;
            $driver->save(false, ['availability_status', 'updated_at']);

            $vehicle->status = VehicleStatus::IN_USE;
            $vehicle->save(false, ['status', 'updated_at']);

            (new AuditLogService())->log('delivery.assign', 'delivery_assignment', (int) $assignment->id, null, [
                'delivery_id' => (int) $delivery->id,
                'driver_id' => $driverId,
                'vehicle_id' => $vehicleId,
            ]);

            (new NotificationService())->notifyUser(
                (int) $driver->user_id,
                'New delivery assigned',
                sprintf(
                    'Delivery %s for order %s has been assigned to you.',
                    $delivery->delivery_number,
                    $delivery->order->order_number,
                ),
                \common\enums\NotificationType::ASSIGNMENT,
            );

            $transaction->commit();
            return $assignment;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }
}
