<?php

declare(strict_types=1);

namespace common\services;

use common\components\ReferenceGenerator;
use common\enums\DeliveryStatus;
use common\enums\DriverAvailability;
use common\enums\NotificationType;
use common\enums\OrderStatus;
use common\enums\VehicleStatus;
use common\exceptions\ServiceException;
use common\exceptions\ValidationException;
use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\DeliveryAttempt;
use common\models\DeliveryStatusHistory;
use common\models\Order;
use Yii;

/**
 * Delivery lifecycle. Assigned status can only be produced by the assignment
 * service, never by a direct status form submission.
 */
class DeliveryService
{
    public function createForOrder(Order $order, ?string $scheduledAt, ?string $remarks, int $actorId): Delivery
    {
        if ($order->getDelivery()->exists()) {
            throw new ServiceException('This order already has a delivery (one order = at most one delivery).');
        }
        if (in_array($order->status, [OrderStatus::CANCELLED, OrderStatus::COMPLETED, OrderStatus::PENDING], true)) {
            throw new ServiceException('Confirm the order before creating its delivery.');
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $delivery = new Delivery();
            $delivery->order_id = (int) $order->id;
            $delivery->delivery_number = ReferenceGenerator::deliveryNumber();
            $delivery->status = DeliveryStatus::PENDING;
            $delivery->scheduled_at = $this->displayToUtc($scheduledAt);
            $delivery->remarks = $remarks;

            if (!$delivery->validate()) {
                throw ValidationException::fromModel($delivery);
            }
            $delivery->save(false);

            $this->writeHistory($delivery, null, DeliveryStatus::PENDING, $actorId, 'Delivery created');
            (new AuditLogService())->log('delivery.create', 'delivery', (int) $delivery->id, null, [
                'order_id' => (int) $order->id,
                'delivery_number' => $delivery->delivery_number,
            ]);

            $transaction->commit();
            return $delivery;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function transition(
        Delivery $delivery,
        string $newStatus,
        int $actorId,
        ?string $remarks = null,
        ?string $failureReason = null,
    ): Delivery {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $this->applyStatus($delivery, $newStatus, $actorId, $remarks, $failureReason);
            $transaction->commit();
            return $delivery;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    /**
     * Applies a driver/back-office status change without owning a transaction.
     */
    public function applyStatus(
        Delivery $delivery,
        string $newStatus,
        int $actorId,
        ?string $remarks = null,
        ?string $failureReason = null,
        bool $allowAssigned = false,
    ): void {
        $from = $delivery->status;

        if ($newStatus === DeliveryStatus::ASSIGNED && !$allowAssigned) {
            throw new ServiceException('Use the delivery assignment action to assign a driver and vehicle.');
        }
        if ($newStatus === DeliveryStatus::PENDING) {
            throw new ServiceException('A delivery cannot be moved back to pending.');
        }
        if (!DeliveryStatus::canTransition($from, $newStatus)) {
            throw new ServiceException(sprintf(
                'Delivery status cannot change from "%s" to "%s".',
                DeliveryStatus::labels()[$from] ?? $from,
                DeliveryStatus::labels()[$newStatus] ?? $newStatus,
            ));
        }

        $now = gmdate('Y-m-d H:i:s');

        if ($newStatus === DeliveryStatus::FAILED && trim((string) $failureReason) === '') {
            throw new ServiceException('A failure reason is required when marking a delivery as failed.');
        }

        $delivery->status = $newStatus;
        if ($newStatus === DeliveryStatus::PICKED_UP && $delivery->picked_up_at === null) {
            $delivery->picked_up_at = $now;
        }
        if ($newStatus === DeliveryStatus::DELIVERED) {
            $delivery->delivered_at = $now;
            if ($delivery->picked_up_at === null) {
                $delivery->picked_up_at = $now;
            }
        }

        $attributes = ['status', 'picked_up_at', 'delivered_at', 'updated_at'];
        $delivery->save(false, $attributes);

        $this->writeHistory($delivery, $from, $newStatus, $actorId, $remarks);

        if ($newStatus === DeliveryStatus::FAILED) {
            $this->createAttempt($delivery, (string) $failureReason, $remarks);
        }

        if ($newStatus === DeliveryStatus::DELIVERED && $delivery->order !== null) {
            (new OrderService())->completeFromDelivery($delivery->order, $actorId, $remarks ?: 'Delivery marked as delivered');
        }

        if (in_array($newStatus, [DeliveryStatus::DELIVERED, DeliveryStatus::FAILED, DeliveryStatus::RETURNED], true)) {
            $this->releaseResources($delivery);
        }

        (new AuditLogService())->log('delivery.status', 'delivery', (int) $delivery->id, ['status' => $from], [
            'status' => $newStatus,
            'remarks' => $remarks,
        ]);

        $this->notifyStatusChange($delivery, $newStatus, $actorId);
    }

    /**
     * Sets the delivery to assigned. Only called inside the assignment
     * transaction.
     */
    public function markAssigned(Delivery $delivery, int $actorId): void
    {
        if (!in_array($delivery->status, [DeliveryStatus::PENDING, DeliveryStatus::FAILED, DeliveryStatus::ASSIGNED], true)) {
            throw new ServiceException('Only a pending or failed delivery can be assigned.');
        }

        $from = $delivery->status;
        if ($from === DeliveryStatus::ASSIGNED) {
            return;
        }

        $delivery->status = DeliveryStatus::ASSIGNED;
        $delivery->save(false, ['status', 'updated_at']);
        $this->writeHistory($delivery, $from, DeliveryStatus::ASSIGNED, $actorId, 'Driver and vehicle assigned');
        (new AuditLogService())->log('delivery.status', 'delivery', (int) $delivery->id, ['status' => $from], ['status' => DeliveryStatus::ASSIGNED]);
    }

    private function createAttempt(Delivery $delivery, string $failureReason, ?string $remarks): void
    {
        $max = (int) DeliveryAttempt::find()->andWhere(['delivery_id' => $delivery->id])->max('attempt_number');

        $attempt = new DeliveryAttempt();
        $attempt->delivery_id = (int) $delivery->id;
        $attempt->attempt_number = $max + 1;
        $attempt->failure_reason = $failureReason;
        $attempt->remarks = $remarks;
        $attempt->save(false);
    }

    private function releaseResources(Delivery $delivery): void
    {
        $assignment = DeliveryAssignment::find()
            ->andWhere(['delivery_id' => $delivery->id, 'unassigned_at' => null])
            ->one();
        if ($assignment === null) {
            return;
        }

        $assignment->unassigned_at = gmdate('Y-m-d H:i:s');
        $assignment->save(false, ['unassigned_at']);

        $driver = $assignment->driver;
        if ($driver !== null && $driver->availability_status === DriverAvailability::ON_DELIVERY) {
            $driver->availability_status = DriverAvailability::AVAILABLE;
            $driver->save(false, ['availability_status', 'updated_at']);
        }

        $vehicle = $assignment->vehicle;
        if ($vehicle !== null && $vehicle->status === VehicleStatus::IN_USE) {
            // Keep the vehicle in use if the driver still has another active delivery.
            $stillBusy = DeliveryAssignment::find()
                ->alias('da')
                ->innerJoin('{{%deliveries}} d', 'd.id = da.delivery_id')
                ->andWhere(['da.driver_id' => $assignment->driver_id, 'da.unassigned_at' => null])
                ->andWhere(['not in', 'd.status', [DeliveryStatus::DELIVERED, DeliveryStatus::FAILED, DeliveryStatus::RETURNED]])
                ->exists();
            if (!$stillBusy) {
                $vehicle->status = VehicleStatus::AVAILABLE;
                $vehicle->save(false, ['status', 'updated_at']);
            }
        }
    }

    private function notifyStatusChange(Delivery $delivery, string $newStatus, int $actorId): void
    {
        $order = $delivery->order;
        $driverUserIds = [];
        foreach (DeliveryAssignment::find()->andWhere(['delivery_id' => $delivery->id])->all() as $assignment) {
            $userId = $assignment->driver?->user_id;
            if ($userId !== null) {
                $driverUserIds[(int) $userId] = (int) $userId;
            }
        }

        $notifier = new NotificationService();
        foreach ($driverUserIds as $userId) {
            if ($userId === $actorId) {
                continue;
            }
            $notifier->notifyUser(
                $userId,
                'Delivery ' . $delivery->delivery_number . ' updated',
                sprintf('Delivery %s is now %s.', $delivery->delivery_number, DeliveryStatus::labels()[$newStatus] ?? $newStatus),
                NotificationType::STATUS,
            );
        }

        // Drivers' own updates are surfaced to the back office.
        if ($order !== null && $actorId !== null) {
            $actorIsDriver = false;
            foreach ($driverUserIds as $userId) {
                if ($userId === $actorId) {
                    $actorIsDriver = true;
                }
            }
            if ($actorIsDriver) {
                $notifier->notifyRoles(
                    ['super_admin', 'admin', 'staff'],
                    'Delivery ' . $delivery->delivery_number . ' ' . str_replace('_', ' ', $newStatus),
                    sprintf('Order %s delivery is now %s.', $order->order_number, DeliveryStatus::labels()[$newStatus] ?? $newStatus),
                    NotificationType::STATUS,
                    $actorId,
                );
            }
        }
    }

    private function writeHistory(Delivery $delivery, ?string $from, string $to, int $actorId, ?string $remarks): void
    {
        $history = new DeliveryStatusHistory();
        $history->delivery_id = (int) $delivery->id;
        $history->old_status = $from;
        $history->new_status = $to;
        $history->changed_by = $actorId;
        $history->remarks = $remarks;
        $history->save(false);
    }

    /**
     * Converts a browser datetime-local value (business timezone) to UTC.
     */
    public function displayToUtc(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        try {
            $tz = new \DateTimeZone(Yii::$app->params['displayTimeZone'] ?? 'Asia/Phnom_Penh');
            $date = new \DateTime($value, $tz);
            $date->setTimezone(new \DateTimeZone('UTC'));
            return $date->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            throw new ServiceException('Invalid scheduled date/time.');
        }
    }
}
