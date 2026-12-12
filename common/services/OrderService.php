<?php

declare(strict_types=1);

namespace common\services;

use common\components\ReferenceGenerator;
use common\enums\NotificationType;
use common\enums\OrderStatus;
use common\exceptions\ServiceException;
use common\exceptions\ValidationException;
use common\models\Order;
use common\models\OrderAddress;
use common\models\OrderItem;
use common\models\OrderStatusHistory;
use common\models\Payment;
use Yii;

/**
 * Order aggregate operations.
 *
 * total_amount = SUM(order_items.subtotal) + delivery_fee
 */
class OrderService
{
    public function create(
        array $data,
        array $items,
        array $addresses,
        string $paymentMethod,
        int $actorId,
    ): Order {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $order = new Order();
            $order->customer_id = (int) ($data['customer_id'] ?? 0);
            $order->created_by = $actorId;
            $order->delivery_fee = $this->money($data['delivery_fee'] ?? 0);
            $order->notes = $data['notes'] ?? null;
            $order->status = OrderStatus::PENDING;
            $order->order_number = ReferenceGenerator::orderNumber();
            $order->tracking_number = ReferenceGenerator::trackingNumber();

            if (!$order->validate()) {
                throw ValidationException::fromModel($order);
            }
            $order->save(false);

            $this->replaceItems($order, $items);
            $this->replaceAddresses($order, $addresses);
            $this->recomputeTotal($order);

            (new PaymentService())->createForOrder($order, $paymentMethod);

            $this->writeHistory($order, null, OrderStatus::PENDING, $actorId, 'Order created');

            (new AuditLogService())->log('order.create', 'order', (int) $order->id, null, [
                'order_number' => $order->order_number,
                'total_amount' => $order->total_amount,
                'customer_id' => (int) $order->customer_id,
            ]);

            (new NotificationService())->notifyRoles(
                ['super_admin', 'admin', 'staff'],
                'New order ' . $order->order_number,
                sprintf('A new order for %s was created.', $order->customer?->customer_name ?? ('customer #' . $order->customer_id)),
                NotificationType::SYSTEM,
                $actorId,
            );

            $transaction->commit();
            return $order;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function update(Order $order, array $data, array $items, array $addresses): Order
    {
        if (in_array($order->status, OrderStatus::terminal(), true)) {
            throw new ServiceException('Completed or cancelled orders cannot be edited.');
        }
        if ($order->getDelivery()->exists()) {
            throw new ServiceException('This order already has a delivery and can no longer be edited.');
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $old = $order->getOldAttributes();
            $order->delivery_fee = $this->money($data['delivery_fee'] ?? $order->delivery_fee);
            $order->notes = $data['notes'] ?? $order->notes;
            $order->customer_id = (int) ($data['customer_id'] ?? $order->customer_id);

            if (!$order->validate()) {
                throw ValidationException::fromModel($order);
            }
            $order->save(false);

            $this->replaceItems($order, $items);
            $this->replaceAddresses($order, $addresses);
            $this->recomputeTotal($order);

            $payment = $order->payment;
            if ($payment !== null && $payment->payment_status === \common\enums\PaymentStatus::PENDING) {
                $payment->amount = $order->total_amount;
                $payment->save(false, ['amount', 'updated_at']);
            }

            (new AuditLogService())->log('order.update', 'order', (int) $order->id, $old, $order->getAttributes());

            $transaction->commit();
            return $order;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    /**
     * Public transition entry point used by controllers.
     */
    public function transition(Order $order, string $newStatus, int $actorId, ?string $remarks = null): Order
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $this->applyStatus($order, $newStatus, $actorId, $remarks);
            $transaction->commit();
            return $order;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    /**
     * Apply a status transition without managing the transaction. Used by
     * delivery/assignment services that already own the transaction.
     */
    public function applyStatus(Order $order, string $newStatus, int $actorId, ?string $remarks = null, bool $notify = true): void
    {
        $from = $order->status;

        if (!OrderStatus::canTransition($from, $newStatus)) {
            throw new ServiceException(sprintf(
                'Order status cannot change from "%s" to "%s".',
                OrderStatus::labels()[$from] ?? $from,
                OrderStatus::labels()[$newStatus] ?? $newStatus,
            ));
        }

        if ($newStatus === OrderStatus::CANCELLED && $order->getDelivery()->exists()) {
            throw new ServiceException('This order already has a delivery. Cancel is only allowed before a delivery is created.');
        }

        $order->status = $newStatus;
        $order->save(false, ['status', 'updated_at']);

        $this->writeHistory($order, $from, $newStatus, $actorId, $remarks);

        (new AuditLogService())->log('order.status', 'order', (int) $order->id, ['status' => $from], ['status' => $newStatus, 'remarks' => $remarks]);

        if ($notify) {
            (new NotificationService())->notifyRoles(
                ['super_admin', 'admin', 'staff'],
                'Order ' . $order->order_number . ' ' . strtolower(OrderStatus::labels()[$newStatus] ?? $newStatus),
                sprintf('Order %s moved from %s to %s.', $order->order_number, $from, $newStatus),
                NotificationType::STATUS,
                $actorId,
            );
        }
    }

    /**
     * Advance an order to "dispatched" when a driver is assigned. Runs inside
     * the caller's transaction.
     */
    public function advanceToDispatched(Order $order, int $actorId): void
    {
        if ($order->status === OrderStatus::DISPATCHED) {
            return;
        }
        if (in_array($order->status, [OrderStatus::COMPLETED, OrderStatus::CANCELLED], true)) {
            throw new ServiceException('A completed or cancelled order cannot be dispatched.');
        }

        $path = [
            OrderStatus::PENDING => [OrderStatus::CONFIRMED, OrderStatus::PROCESSING, OrderStatus::DISPATCHED],
            OrderStatus::CONFIRMED => [OrderStatus::PROCESSING, OrderStatus::DISPATCHED],
            OrderStatus::PROCESSING => [OrderStatus::DISPATCHED],
        ][$order->status] ?? [];

        foreach ($path as $index => $status) {
            $this->applyStatus(
                $order,
                $status,
                $actorId,
                $index === count($path) - 1 ? 'Auto-advanced on driver assignment' : null,
                $index === count($path) - 1,
            );
        }
    }

    /**
     * Mark the order complete after a successful delivery.
     */
    public function completeFromDelivery(Order $order, int $actorId, ?string $remarks = null): void
    {
        if ($order->status === OrderStatus::COMPLETED) {
            return;
        }
        if ($order->status === OrderStatus::CANCELLED) {
            throw new ServiceException('A cancelled order cannot be completed by a delivery.');
        }

        if (OrderStatus::canTransition($order->status, OrderStatus::COMPLETED)) {
            $this->applyStatus($order, OrderStatus::COMPLETED, $actorId, $remarks ?: 'Delivery marked as delivered');
            return;
        }

        // Delivery may complete before status reached "dispatched" (e.g. manual
        // back-office correction); record the jump explicitly for the audit trail.
        $from = $order->status;
        $order->status = OrderStatus::COMPLETED;
        $order->save(false, ['status', 'updated_at']);
        $this->writeHistory($order, $from, OrderStatus::COMPLETED, $actorId, $remarks ?: 'Delivery marked as delivered');
        (new AuditLogService())->log('order.status', 'order', (int) $order->id, ['status' => $from], ['status' => OrderStatus::COMPLETED]);
    }

    public function recomputeTotal(Order $order): void
    {
        $itemSum = (float) OrderItem::find()->andWhere(['order_id' => $order->id])->sum('subtotal');
        $order->total_amount = $this->money($itemSum + (float) $order->delivery_fee);
        $order->save(false, ['total_amount', 'updated_at']);
    }

    private function replaceItems(Order $order, array $items): void
    {
        $rows = [];
        $errors = [];
        foreach ($items as $row) {
            if (empty($row['item_name'])) {
                continue;
            }
            $item = new OrderItem();
            $item->order_id = (int) $order->id;
            $item->item_name = trim((string) $row['item_name']);
            $item->quantity = (int) ($row['quantity'] ?? 1);
            $item->unit_price = $this->money($row['unit_price'] ?? 0);
            if (!$item->validate()) {
                $errors = array_merge($errors, $item->getErrors());
                continue;
            }
            $rows[] = $item;
        }

        if ($rows === []) {
            throw ValidationException::fromErrors(['items' => ['At least one order item is required.']]);
        }
        if ($errors !== []) {
            throw ValidationException::fromErrors($errors);
        }

        OrderItem::deleteAll(['order_id' => $order->id]);
        foreach ($rows as $row) {
            $row->save(false);
        }
    }

    private function replaceAddresses(Order $order, array $addresses): void
    {
        $errors = [];
        $valid = [];

        foreach ([\common\enums\AddressType::PICKUP, \common\enums\AddressType::DELIVERY] as $type) {
            $row = $addresses[$type] ?? [];
            if (empty($row['full_address']) && empty($row['address'])) {
                if ($type === \common\enums\AddressType::DELIVERY) {
                    throw ValidationException::fromErrors(['addresses' => ['A delivery address is required.']]);
                }
                continue;
            }

            $address = new OrderAddress();
            $address->order_id = (int) $order->id;
            $address->address_type = $type;
            $address->recipient_name = $row['recipient_name'] ?? null;
            $address->recipient_phone = $row['recipient_phone'] ?? null;
            $address->full_address = $row['full_address'] ?? $row['address'];
            $address->latitude = $row['latitude'] ?? null;
            $address->longitude = $row['longitude'] ?? null;

            if (!$address->validate()) {
                $errors = array_merge($errors, $address->getErrors());
                continue;
            }
            $valid[] = $address;
        }

        if ($errors !== []) {
            throw ValidationException::fromErrors($errors);
        }

        OrderAddress::deleteAll(['order_id' => $order->id]);
        foreach ($valid as $address) {
            $address->save(false);
        }
    }

    private function writeHistory(Order $order, ?string $from, string $to, int $actorId, ?string $remarks): void
    {
        $history = new OrderStatusHistory();
        $history->order_id = (int) $order->id;
        $history->old_status = $from;
        $history->new_status = $to;
        $history->changed_by = $actorId;
        $history->remarks = $remarks;
        $history->save(false);
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
