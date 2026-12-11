<?php

declare(strict_types=1);

namespace common\services;

use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\DeliveryAttempt;
use common\models\DeliveryProof;
use common\models\DeliveryReturn;
use common\models\DeliveryStatusHistory;
use common\models\Driver;
use common\models\Vehicle;
use Yii;
use yii\base\Component;
use yii\base\InvalidCallException;
use yii\base\NotSupportedException;
use yii\web\UploadedFile;

/**
 * Delivery execution state machine (Step 4).
 *
 * Enforces the valid transitions across the 13 delivery statuses, closes
 * (never overwrites) the previous `delivery_assignments` row when a driver
 * is (re)assigned, and logs every transition in `delivery_status_history`.
 *
 * Status flow:
 *
 *   pending(10) -> confirmed(20) -> ready_for_dispatch(30) -> assigned(40)
 *   -> accepted(50) -> going_to_pickup(60) -> picked_up(70)
 *   -> in_transit(80) -> arrived(90) -> delivered(100)
 *
 * Side branches: in_transit/arrived -> failed(110); failed/arrived
 * -> returned(120); any active status -> cancelled(130).
 *
 * All mutating operations run inside a transaction and row-lock the
 * delivery (`SELECT ... FOR UPDATE`) so concurrent dispatch / driver
 * actions cannot interleave.
 *
 * Errors: invalid transitions and authorization mismatches throw
 * [[InvalidCallException]] (API tier maps it to 409 Conflict).
 */
class DeliveryService extends Component
{
    /**
     * Transition map: status => list of statuses it may move to.
     *
     * `assigned` may repeat via re-assignment (handled by
     * [[assignDriver()]], which re-enters 40 without a plain transition).
     */
    private const TRANSITIONS = [
        Delivery::STATUS_PENDING => [Delivery::STATUS_CONFIRMED, Delivery::STATUS_CANCELLED],
        Delivery::STATUS_CONFIRMED => [Delivery::STATUS_READY_FOR_DISPATCH, Delivery::STATUS_CANCELLED],
        Delivery::STATUS_READY_FOR_DISPATCH => [Delivery::STATUS_ASSIGNED, Delivery::STATUS_CANCELLED],
        Delivery::STATUS_ASSIGNED => [Delivery::STATUS_ACCEPTED, Delivery::STATUS_CANCELLED],
        Delivery::STATUS_ACCEPTED => [Delivery::STATUS_GOING_TO_PICKUP, Delivery::STATUS_CANCELLED],
        Delivery::STATUS_GOING_TO_PICKUP => [Delivery::STATUS_PICKED_UP, Delivery::STATUS_CANCELLED],
        Delivery::STATUS_PICKED_UP => [Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_CANCELLED],
        Delivery::STATUS_IN_TRANSIT => [Delivery::STATUS_ARRIVED, Delivery::STATUS_FAILED, Delivery::STATUS_CANCELLED],
        Delivery::STATUS_ARRIVED => [Delivery::STATUS_DELIVERED, Delivery::STATUS_FAILED, Delivery::STATUS_RETURNED],
        Delivery::STATUS_DELIVERED => [],
        Delivery::STATUS_FAILED => [Delivery::STATUS_RETURNED],
        Delivery::STATUS_RETURNED => [],
        Delivery::STATUS_CANCELLED => [],
    ];

    /** Statuses a driver may post themselves into (mobile job flow). */
    private const DRIVER_TRANSITIONS = [
        Delivery::STATUS_GOING_TO_PICKUP,
        Delivery::STATUS_PICKED_UP,
        Delivery::STATUS_IN_TRANSIT,
        Delivery::STATUS_ARRIVED,
    ];

    /** MIME types accepted for the PoD photo. */
    private const ALLOWED_PHOTO_MIME = ['image/jpeg', 'image/png', 'image/webp'];
    /** MIME types accepted for the customer signature. */
    private const ALLOWED_SIGNATURE_MIME = ['image/png', 'image/jpeg'];
    private const MAX_PHOTO_BYTES = 8 * 1024 * 1024;
    private const MAX_SIGNATURE_BYTES = 1024 * 1024;

    /**
     * Which statuses a delivery may currently be in for a driver
     * (re)assignment: ready-for-dispatch, or driver-active (a swap).
     */
    private const ASSIGNABLE_STATUSES = [
        Delivery::STATUS_READY_FOR_DISPATCH,
        Delivery::STATUS_ASSIGNED,
        Delivery::STATUS_ACCEPTED,
        Delivery::STATUS_GOING_TO_PICKUP,
        Delivery::STATUS_PICKED_UP,
        Delivery::STATUS_IN_TRANSIT,
        Delivery::STATUS_ARRIVED,
    ];

    /**
     * Whether `$to` is a legal next status for `$from`.
     */
    public function canTransition(int $from, int $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /**
     * The legal next statuses for `$from`.
     *
     * @return int[]
     */
    public function allowedTransitions(int $from): array
    {
        return self::TRANSITIONS[$from] ?? [];
    }

    /**
     * Admin: confirm a pending delivery (validates it for dispatch).
     */
    public function confirmDelivery(int $deliveryId, int $byUserId, ?string $note = null): Delivery
    {
        $delivery = $this->lockedTransition($deliveryId, Delivery::STATUS_CONFIRMED, $byUserId, $note);
        $this->emitStatusEvent($delivery);

        return $delivery;
    }

    /**
     * Admin: mark a confirmed delivery ready for dispatch.
     */
    public function markReadyForDispatch(int $deliveryId, int $byUserId, ?string $note = null): Delivery
    {
        $delivery = $this->lockedTransition($deliveryId, Delivery::STATUS_READY_FOR_DISPATCH, $byUserId, $note);
        $this->emitStatusEvent($delivery);

        return $delivery;
    }

    /**
     * Admin: cancel an active delivery.
     *
     * Closes the active assignment as REVOKED and frees the driver.
     */
    public function cancelDelivery(int $deliveryId, int $byUserId, ?string $note = null): Delivery
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $delivery = $this->lockDelivery($deliveryId);
            $this->assertCanTransition($delivery, Delivery::STATUS_CANCELLED);

            $delivery->status = Delivery::STATUS_CANCELLED;
            $delivery->cancelled_at = $this->now();
            $this->saveDelivery($delivery);

            $closedDriverId = $this->closeActiveAssignment($deliveryId, DeliveryAssignment::STATUS_REVOKED, 'Cancelled: ' . ($note ?: 'by dispatcher'));
            $this->releaseDriver($closedDriverId);
            $this->logStatus($delivery, Delivery::STATUS_CANCELLED, null, $note);

            $tx->commit();
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }

        $this->emitStatusEvent($delivery);

        return $delivery;
    }

    /**
     * Admin / driver: return a failed (or refused-at-arrival) delivery
     * to the sender and write the `delivery_returns` record.
     */
    public function markReturned(int $deliveryId, int $byUserId, int $reason, ?string $reasonNote = null, ?string $returnedTo = null): Delivery
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $delivery = $this->lockDelivery($deliveryId);
            $this->assertCanTransition($delivery, Delivery::STATUS_RETURNED);

            $delivery->status = Delivery::STATUS_RETURNED;
            $this->saveDelivery($delivery);

            $ret = new DeliveryReturn();
            $ret->delivery_id = $delivery->id;
            $ret->reason = $reason;
            $ret->reason_note = $reasonNote;
            $ret->returned_at = $this->now();
            $ret->returned_to = $returnedTo;
            $ret->processed_by = $byUserId;
            $ret->status = DeliveryReturn::STATUS_PENDING;
            if (!$ret->save(false)) {
                throw new InvalidCallException('Return record save failed: ' . json_encode($ret->getErrors()));
            }

            $closedDriverId = $this->closeActiveAssignment($deliveryId, DeliveryAssignment::STATUS_COMPLETED, 'Returned to sender');
            $this->releaseDriver($closedDriverId);
            $this->logStatus($delivery, Delivery::STATUS_RETURNED, null, 'Returned: ' . DeliveryReturn::REASON_MAP[$reason]);

            $tx->commit();
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }

        $this->emitStatusEvent($delivery);

        return $delivery;
    }

    /**
     * Assign a driver (and optionally a vehicle) to a delivery.
     *
     * If a driver is already on the delivery the previous
     * `delivery_assignments` row is closed as REASSIGNED (with
     * `unassigned_at`) and a fresh ACTIVE row is inserted — history is
     * never overwritten. The delivery (re-)enters `assigned`.
     */
    public function assignDriver(int $deliveryId, int $driverId, ?int $vehicleId, int $assignedBy): Delivery
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $delivery = $this->lockDelivery($deliveryId);

            if (!in_array((int) $delivery->status, self::ASSIGNABLE_STATUSES, true)) {
                throw new InvalidCallException(sprintf(
                    'Delivery #%d is %s; a driver can only be (re)assigned from %s.',
                    $deliveryId,
                    Delivery::STATUS_MAP[$delivery->status] ?? '?',
                    implode('/', array_map(fn ($s) => Delivery::STATUS_MAP[$s], self::ASSIGNABLE_STATUSES))
                ));
            }

            $driver = Driver::find()->where(['id' => $driverId, 'status' => Driver::STATUS_ACTIVE])->one();
            if ($driver === null) {
                throw new InvalidCallException("Driver #{$driverId} not found or inactive.");
            }

            if ($vehicleId !== null) {
                $vehicle = Vehicle::find()->where(['id' => $vehicleId, 'status' => Vehicle::STATUS_ACTIVE])->one();
                if ($vehicle === null) {
                    throw new InvalidCallException("Vehicle #{$vehicleId} not found or inactive.");
                }
            }

            $oldStatus = (int) $delivery->status;

            // Close (never overwrite) this delivery's current active assignment.
            $active = DeliveryAssignment::find()
                ->where(['delivery_id' => $deliveryId, 'status' => DeliveryAssignment::STATUS_ACTIVE])
                ->one();

            if ($active !== null && (int) $active->driver_id === $driverId) {
                throw new InvalidCallException('This driver is already assigned to the delivery.');
            }

            // Capacity: a driver may hold up to max_active_deliveries active
            // assignments at once. Count current active assignments on *other*
            // deliveries (this delivery's own row is closed/replaced below).
            $otherActive = DeliveryAssignment::find()
                ->where(['driver_id' => $driverId, 'status' => DeliveryAssignment::STATUS_ACTIVE])
                ->andWhere(['<>', 'delivery_id', $deliveryId])
                ->count('id');
            if (!$driver->canAcceptMoreDeliveries($otherActive + 1)) {
                throw new InvalidCallException(sprintf(
                    'Driver %s is at capacity (%d / %d active deliveries).',
                    $driver->driver_code,
                    $driver->getActiveDeliveryCount(),
                    $driver->getEffectiveCapacity()
                ));
            }

            if ($active !== null) {
                $previousDriverId = (int) $active->driver_id;
                $active->status = DeliveryAssignment::STATUS_REASSIGNED;
                $active->unassigned_at = $this->now();
                if (!$active->save(false)) {
                    throw new InvalidCallException('Could not close previous assignment: ' . json_encode($active->getErrors()));
                }

                // Free the replaced driver back to the available pool.
                $previous = Driver::findOne($previousDriverId);
                if ($previous !== null && (int) $previous->availability !== Driver::AVAILABILITY_UNAVAILABLE) {
                    $previous->availability = Driver::AVAILABILITY_AVAILABLE;
                    $previous->save(false);
                }
            }

            $row = new DeliveryAssignment();
            $row->delivery_id = $deliveryId;
            $row->driver_id = $driverId;
            $row->vehicle_id = $vehicleId;
            $row->assigned_by = $assignedBy;
            $row->assigned_at = $this->now();
            $row->status = DeliveryAssignment::STATUS_ACTIVE;
            if (!$row->save(false)) {
                throw new InvalidCallException('Assignment save failed: ' . json_encode($row->getErrors()));
            }

            $delivery->status = Delivery::STATUS_ASSIGNED;
            $this->saveDelivery($delivery);

            $driver->availability = Driver::AVAILABILITY_ON_DELIVERY;
            $driver->save(false);

            $this->logStatus(
                $delivery,
                Delivery::STATUS_ASSIGNED,
                $driverId,
                ($oldStatus === Delivery::STATUS_ASSIGNED ? 'Reassigned to' : 'Assigned to') . ' ' . $driver->driver_code
            );

            $tx->commit();
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }

        $this->emitStatusEvent($delivery);

        return $delivery;
    }

    /**
     * Batch-assign multiple deliveries to a single driver in one database
     * transaction.
     *
     * Each delivery is assigned through the same locked, audited path as
     * [[assignDriver()]] (FOR UPDATE row lock, assignment-row close/reopen,
     * delivery_status_history audit log, live-tracking event). The whole
     * batch succeeds or rolls back together, so a dispatcher can safely
     * assign a route of 1 or many deliveries/items to one driver at once.
     *
     * Capacity is enforced per driver across the batch: if any delivery
     * cannot be assigned (driver inactive, at capacity, or delivery not in
     * an assignable status) the entire transaction is rolled back and an
     * [[InvalidCallException]] is thrown naming the offending delivery.
     *
     * @param int[] $deliveryIds
     * @return Delivery[] the assigned deliveries, keyed by delivery id
     * @throws InvalidCallException when any delivery/driver fails validation
     */
    public function assignMultipleDeliveries(array $deliveryIds, int $driverId, int $assignedBy, ?string $note = null): array
    {
        if ($deliveryIds === []) {
            return [];
        }

        $driver = Driver::find()->where(['id' => $driverId, 'status' => Driver::STATUS_ACTIVE])->one();
        if ($driver === null) {
            throw new InvalidCallException("Driver #{$driverId} not found or inactive.");
        }

        $results = [];
        $tx = Yii::$app->db->beginTransaction();
        try {
            foreach ($deliveryIds as $deliveryId) {
                $deliveryId = (int) $deliveryId;
                $delivery = $this->lockDelivery($deliveryId);

                if (!in_array((int) $delivery->status, self::ASSIGNABLE_STATUSES, true)) {
                    throw new InvalidCallException(sprintf(
                        'Delivery #%d is %s; cannot batch-assign.',
                        $deliveryId,
                        Delivery::STATUS_MAP[$delivery->status] ?? '?'
                    ));
                }

                // Close any current active assignment on this delivery.
                $active = DeliveryAssignment::find()
                    ->where(['delivery_id' => $deliveryId, 'status' => DeliveryAssignment::STATUS_ACTIVE])
                    ->one();
                if ($active !== null && (int) $active->driver_id === $driverId) {
                    throw new InvalidCallException('Driver is already assigned to delivery #' . $deliveryId . '.');
                }
                if ($active !== null) {
                    $previousDriverId = (int) $active->driver_id;
                    $active->status = DeliveryAssignment::STATUS_REASSIGNED;
                    $active->unassigned_at = $this->now();
                    if (!$active->save(false)) {
                        throw new InvalidCallException('Could not close previous assignment: ' . json_encode($active->getErrors()));
                    }
                    $previous = Driver::findOne($previousDriverId);
                    if ($previous !== null && (int) $previous->availability !== Driver::AVAILABILITY_UNAVAILABLE) {
                        $previous->availability = Driver::AVAILABILITY_AVAILABLE;
                        $previous->save(false);
                    }
                }

                // Capacity check across the whole batch (counts assignments
                // already created earlier in this transaction).
                $otherActive = DeliveryAssignment::find()
                    ->where(['driver_id' => $driverId, 'status' => DeliveryAssignment::STATUS_ACTIVE])
                    ->andWhere(['<>', 'delivery_id', $deliveryId])
                    ->count('id');
                if (!$driver->canAcceptMoreDeliveries($otherActive + 1)) {
                    throw new InvalidCallException(sprintf(
                        'Driver %s is at capacity (%d / %d); cannot assign delivery #%d.',
                        $driver->driver_code,
                        $driver->getActiveDeliveryCount(),
                        $driver->getEffectiveCapacity(),
                        $deliveryId
                    ));
                }

                $row = new DeliveryAssignment();
                $row->delivery_id = $deliveryId;
                $row->driver_id = $driverId;
                $row->vehicle_id = null;
                $row->assigned_by = $assignedBy;
                $row->assigned_at = $this->now();
                $row->status = DeliveryAssignment::STATUS_ACTIVE;
                if (!$row->save(false)) {
                    throw new InvalidCallException('Assignment save failed: ' . json_encode($row->getErrors()));
                }

                $delivery->status = Delivery::STATUS_ASSIGNED;
                $this->saveDelivery($delivery);

                $driver->availability = Driver::AVAILABILITY_ON_DELIVERY;
                $driver->save(false);

                $this->logStatus(
                    $delivery,
                    Delivery::STATUS_ASSIGNED,
                    $driverId,
                    'Batch-assigned to ' . $driver->driver_code . ($note !== null ? ' (' . $note . ')' : '')
                );

                $results[$deliveryId] = $delivery;
            }

            $tx->commit();
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }

        foreach ($results as $delivery) {
            $this->emitStatusEvent($delivery);
        }

        return $results;
    }

    public function acceptJob(int $deliveryId, int $driverId): Delivery
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $delivery = $this->lockDelivery($deliveryId);
            $this->assertDriverOnDelivery($delivery, $driverId);
            $this->assertCanTransition($delivery, Delivery::STATUS_ACCEPTED);

            $delivery->status = Delivery::STATUS_ACCEPTED;
            $this->saveDelivery($delivery);

            $this->logStatus($delivery, Delivery::STATUS_ACCEPTED, $driverId, 'Driver accepted the job');

            $tx->commit();
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }

        $this->emitStatusEvent($delivery);

        return $delivery;
    }

    /**
     * Driver: post one of the in-field statuses (going_to_pickup,
     * picked_up, in_transit, arrived).
     */
    public function driverTransition(int $deliveryId, int $driverId, int $newStatus, ?string $note = null): Delivery
    {
        if (!in_array($newStatus, self::DRIVER_TRANSITIONS, true)) {
            throw new NotSupportedException(
                "Driver transitions only support: " . implode(', ', array_map(
                    fn ($s) => Delivery::STATUS_MAP[$s],
                    self::DRIVER_TRANSITIONS
                ))
            );
        }

        $tx = Yii::$app->db->beginTransaction();
        try {
            $delivery = $this->lockDelivery($deliveryId);
            $this->assertDriverOnDelivery($delivery, $driverId);
            $this->assertCanTransition($delivery, $newStatus);

            $delivery->status = $newStatus;
            $this->saveDelivery($delivery);

            $this->logStatus($delivery, $newStatus, $driverId, $note);

            $tx->commit();
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }

        $this->emitStatusEvent($delivery);

        return $delivery;
    }

    /**
     * Driver: record an attempt (success or failure reason).
     *
     * Success delivers the order (status 100 + `delivered_at`); a failed
     * attempt flips the delivery to `failed` (110). In both cases the
     * assignment is closed as COMPLETED and the driver is released.
     */
    public function recordAttempt(int $deliveryId, int $driverId, int $outcome, ?string $note = null, ?float $latitude = null, ?float $longitude = null): DeliveryAttempt
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $delivery = $this->lockDelivery($deliveryId);
            $this->assertDriverOnDelivery($delivery, $driverId);

            $success = $outcome === DeliveryAttempt::OUTCOME_SUCCESS;
            $target = $success ? Delivery::STATUS_DELIVERED : Delivery::STATUS_FAILED;
            $this->assertCanTransition($delivery, $target);

            $attempt = new DeliveryAttempt();
            $attempt->delivery_id = $deliveryId;
            $attempt->driver_id = $driverId;
            $attempt->attempted_at = $this->now();
            $attempt->outcome = $outcome;
            $attempt->note = $note;
            $attempt->latitude = $latitude;
            $attempt->longitude = $longitude;
            if (!$attempt->save(false)) {
                throw new InvalidCallException('Attempt save failed: ' . json_encode($attempt->getErrors()));
            }

            $delivery->status = $target;
            if ($success) {
                $delivery->delivered_at = $this->now();
            }
            $this->saveDelivery($delivery);

            $closedDriverId = $this->closeActiveAssignment($deliveryId, DeliveryAssignment::STATUS_COMPLETED, $success ? 'Delivered' : 'Attempt failed');
            $this->releaseDriver($closedDriverId);
            $this->logStatus($delivery, $target, $driverId, $success ? 'Delivered (attempt success)' : 'Failed attempt: ' . ($note ?: DeliveryAttempt::OUTCOME_MAP[$outcome] ?? '?'));

            $tx->commit();
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }

        $this->emitStatusEvent($delivery);

        return $attempt;
    }

    /**
     * Driver: capture Proof of Delivery (photo + optional signature).
     *
     * Files are validated (MIME + size) and stored under `@storage`
     * (outside every web root):
     *   photo     -> @storage/delivery-proofs/{delivery_id}/...
     *   signature -> @storage/signatures/{delivery_id}/...
     *
     * Only legal from `arrived`. Completes the delivery (status 100,
     * `delivered_at`) and releases the driver.
     */
    public function captureProof(int $deliveryId, int $driverId, UploadedFile $photo, ?UploadedFile $signature, ?float $latitude = null, ?float $longitude = null): DeliveryProof
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $delivery = $this->lockDelivery($deliveryId);
            $this->assertDriverOnDelivery($delivery, $driverId);
            $this->assertCanTransition($delivery, Delivery::STATUS_DELIVERED);

            $photoRel = $this->storeImage($photo, 'delivery-proofs', $deliveryId, self::ALLOWED_PHOTO_MIME, self::MAX_PHOTO_BYTES, 'Photo');

            $signatureRel = null;
            if ($signature !== null && $signature->tempName !== false && $signature->tempName !== null) {
                $signatureRel = $this->storeImage($signature, 'signatures', $deliveryId, self::ALLOWED_SIGNATURE_MIME, self::MAX_SIGNATURE_BYTES, 'Signature');
            }

            $proof = new DeliveryProof();
            $proof->delivery_id = $deliveryId;
            $proof->photo_path = $photoRel;
            $proof->signature_path = $signatureRel;
            $proof->proof_type = DeliveryProof::TYPE_DELIVERY;
            $proof->latitude = $latitude;
            $proof->longitude = $longitude;
            $proof->recorded_at = $this->now();
            $proof->captured_by = $driverId;
            if (!$proof->save(false)) {
                throw new InvalidCallException('Proof save failed: ' . json_encode($proof->getErrors()));
            }

            $delivery->status = Delivery::STATUS_DELIVERED;
            $delivery->delivered_at = $this->now();
            $this->saveDelivery($delivery);

            $closedDriverId = $this->closeActiveAssignment($deliveryId, DeliveryAssignment::STATUS_COMPLETED, 'Delivered with proof');
            $this->releaseDriver($closedDriverId);
            $this->logStatus($delivery, Delivery::STATUS_DELIVERED, $driverId, 'Proof of delivery captured');

            $tx->commit();
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }

        $this->emitStatusEvent($delivery);

        return $proof;
    }

    // ------------------------------------------------------------------
    // internals
    // ------------------------------------------------------------------

    /**
     * Lock the delivery row (FOR UPDATE) and return it.
     *
     * The vendored Yii2 Query has no forUpdate(); the raw statement
     * holds the row lock for the current transaction.
     */
    private function lockDelivery(int $deliveryId): Delivery
    {
        $tableName = Yii::$app->db->quoteTableName(Delivery::tableName());
        $locked = Yii::$app->db->createCommand(
            "SELECT 1 FROM {$tableName} WHERE id = :id FOR UPDATE",
            [':id' => $deliveryId]
        )->queryScalar();

        $delivery = $locked === false || $locked === null || $locked === ''
            ? null
            : Delivery::findOne($deliveryId);

        if ($delivery === null) {
            throw new InvalidCallException("Delivery #{$deliveryId} not found.");
        }

        return $delivery;
    }

    private function assertCanTransition(Delivery $delivery, int $to): void
    {
        $from = (int) $delivery->status;
        if (!$this->canTransition($from, $to)) {
            throw new InvalidCallException(sprintf(
                'Invalid delivery transition: %s -> %s (delivery #%d). Allowed from here: %s.',
                Delivery::STATUS_MAP[$from] ?? '?',
                Delivery::STATUS_MAP[$to] ?? '?',
                $delivery->id,
                $this->describeAllowed($from)
            ));
        }
    }

    /**
     * The acting driver must hold the delivery's active assignment.
     */
    private function assertDriverOnDelivery(Delivery $delivery, int $driverId): void
    {
        $active = DeliveryAssignment::find()
            ->where(['delivery_id' => $delivery->id, 'status' => DeliveryAssignment::STATUS_ACTIVE])
            ->one();

        if ($active === null || (int) $active->driver_id !== $driverId) {
            throw new InvalidCallException('You are not the assigned driver for this delivery.');
        }
    }

    private function assertDriverExists(int $driverId): Driver
    {
        $driver = Driver::find()->where(['id' => $driverId, 'status' => Driver::STATUS_ACTIVE])->one();
        if ($driver === null) {
            throw new InvalidCallException("Driver #{$driverId} not found or inactive.");
        }

        return $driver;
    }

    /**
     * Advance a delivery to a new status inside a transaction, with row
     * locking and transition validation. Public so other services (e.g.
     * [[PaymentService]]) can advance delivery status through this state
     * machine instead of bypassing it.
     */
    public function lockedTransition(int $deliveryId, int $to, int $byUserId, ?string $note): Delivery
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $delivery = $this->lockDelivery($deliveryId);
            $this->assertCanTransition($delivery, $to);

            $delivery->status = $to;
            $this->saveDelivery($delivery);
            $this->logStatus($delivery, $to, null, $note);

            $tx->commit();
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }

        return $delivery;
    }

    private function saveDelivery(Delivery $delivery): void
    {
        if (!$delivery->save(false)) {
            throw new InvalidCallException('Delivery save failed: ' . json_encode($delivery->getErrors()));
        }
    }

    /**
     * Close the delivery's active assignment with the given terminal
     * status and return the driver id it belonged to (or null). No-op
     * when there is nothing active. (The status change itself is logged
     * by the caller's transition — the closed row is audit data, not a
     * delivery transition.)
     *
     * @return int|null the closed assignment's driver id, or null
     */
    private function closeActiveAssignment(int $deliveryId, int $status, string $note): ?int
    {
        $active = DeliveryAssignment::find()
            ->where(['delivery_id' => $deliveryId, 'status' => DeliveryAssignment::STATUS_ACTIVE])
            ->one();
        if ($active === null) {
            return null;
        }

        $driverId = (int) $active->driver_id;
        $active->status = $status;
        $active->unassigned_at = $this->now();
        if (!$active->save(false)) {
            throw new InvalidCallException('Could not close delivery assignment: ' . json_encode($active->getErrors()));
        }

        return $driverId;
    }

    /**
     * Set the given driver back to AVAILABLE.
     */
    private function releaseDriver(?int $driverId): void
    {
        if ($driverId === null) {
            return;
        }

        $driver = Driver::findOne($driverId);
        if ($driver !== null && (int) $driver->availability !== Driver::AVAILABILITY_UNAVAILABLE) {
            $driver->availability = Driver::AVAILABILITY_AVAILABLE;
            $driver->save(false);
        }
    }

    /**
     * Append a `delivery_status_history` row (the audit trail).
     */
    private function logStatus(?Delivery $delivery, int $newStatus, ?int $driverId, ?string $note): void
    {
        if ($delivery === null) {
            return;
        }

        $row = new DeliveryStatusHistory();
        $row->delivery_id = $delivery->id;
        $row->old_status = isset($delivery->getOldAttributes()['status']) ? (int) $delivery->getOldAttributes()['status'] : null;
        $row->new_status = $newStatus;
        $row->driver_id = $driverId;
        $row->note = $note;
        $row->changed_at = $this->now();
        if (!$row->save(false)) {
            throw new InvalidCallException('Status history save failed: ' . json_encode($row->getErrors()));
        }
    }

    /**
     * Push a `delivery-status` event to the live-tracking WebSocket server
     * after a successful transition. Best-effort: a downed WebSocket
     * server must never fail the delivery transition itself.
     */
    /**
     * Emit the delivery status change event (WebSocket push, listeners).
     * Public so PaymentService can notify listeners after settling a payment.
     */
    public function emitStatusEvent(Delivery $delivery): void
    {
        try {
            $this->tracking()->broadcastDelivery($delivery);
        } catch (\Throwable $e) {
            // Live tracking is fire-and-forget; swallow and move on.
        }
    }

    /**
     * A shared TrackingService instance (lazy so the web app context is
     * available for params / DB).
     */
    private function tracking(): TrackingService
    {
        return new TrackingService();
    }

    /**
     * Persist an uploaded image after MIME + size validation.
     *
     * Returns the relative path (stored in `delivery_proofs`); the file
     * itself lands under `@storage/<kind>/<deliveryId>/`.
     */
    private function storeImage(UploadedFile $file, string $kind, int $deliveryId, array $allowedMime, int $maxBytes, string $label): string
    {
        // The vendored UploadedFile exposes the PHP-supplied MIME type as the
        // `type` property; FileHelper::getMimeType() is unavailable, so we
        // validate against the declared type (trust-but-verify).
        $mime = $file->type;
        if ($mime === null || !in_array($mime, $allowedMime, true)) {
            throw new InvalidCallException(sprintf(
                '%s MIME type "%s" is not accepted (allowed: %s).',
                $label,
                $mime ?? 'unknown',
                implode(', ', $allowedMime)
            ));
        }

        // $file->size holds the upload's byte count (the trimmed build has no
        // filesize(tempName) semantics here).
        $size = $file->size;
        if ($size <= 0 || $size > $maxBytes) {
            throw new InvalidCallException(sprintf(
                '%s must be a non-empty file of at most %d KB.',
                $label,
                intdiv($maxBytes, 1024)
            ));
        }

        $ext = $mime === 'image/png' ? 'png' : ($mime === 'image/webp' ? 'webp' : 'jpg');
        $relative = sprintf('%s/%d/%s_%s.%s', $kind, $deliveryId, gmdate('Ymd-His'), bin2hex(random_bytes(4)), $ext);

        $targetDir = Yii::getAlias('@storage') . '/' . $kind . '/' . $deliveryId;
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new InvalidCallException('Could not create the storage directory for ' . $label . '.');
        }

        if (!$file->saveAs(Yii::getAlias('@storage') . '/' . $relative)) {
            // move_uploaded_file() fails for UploadedFile objects created
            // programmatically (e.g. base64 signature decoded to a temp file).
            // Fall back to a plain copy so non-HTTP-uploaded files still work.
            if (!@copy($file->tempName, Yii::getAlias('@storage') . '/' . $relative)) {
                throw new InvalidCallException('Could not store the ' . strtolower($label) . ' file.');
            }
        }

        return $relative;
    }

    private function now(): string
    {
        // The schema stores UTC DATETIME everywhere.
        return gmdate('Y-m-d H:i:s');
    }

    private function describeAllowed(int $from): string
    {
        $allowed = $this->allowedTransitions($from);
        if ($allowed === []) {
            return 'none (terminal status)';
        }

        return implode(', ', array_map(fn ($s) => Delivery::STATUS_MAP[$s], $allowed));
    }
}
