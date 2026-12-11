<?php

declare(strict_types=1);

namespace common\services;

use common\models\Delivery;
use common\models\Order;
use common\models\OrderAddress;
use common\models\OrderItem;
use common\models\OrderStatusHistory;
use Yii;
use yii\base\Component;
use yii\db\Exception;
use yii\db\Transaction;

/**
 * Order management service.
 *
 * Encapsulates the transactional creation of an order together with its
 * address snapshots (pickup/delivery), line items, status history and the
 * ready-for-dispatch Delivery record.
 *
 * Supports both registered-user orders (created_by is a real user id) and
 * guest bookings (created_by is null, idempotency_key prevents duplicates on
 * retry).
 */
class OrderService extends Component
{
    /**
     * Prefix for generated order numbers.
     */
    public string $orderNumberPrefix = 'ORD';

    /**
     * Prefix for generated tracking numbers.
     */
    public string $trackingNumberPrefix = 'TRK';

    /**
     * Create an order inside a single database transaction.
     *
     * The order is created in `PENDING` status. When `$confirm` is true, the
     * order is moved to `CONFIRMED` and a `Delivery` record (status
     * `PENDING`, i.e. ready for dispatch) is created automatically.
     *
     * Idempotency: when `$idempotencyKey` is provided, an existing order with
     * that key is returned (no duplicate created). This is used by guest
     * bookings to survive page refresh / retry.
     *
     * @param array $orderAttributes attributes for the Order model
     * @param array $addresses list of address snapshots with keys matching
     *        OrderAddress attributes (must include `address_type` = pickup/delivery)
     * @param array $items list of line items with keys matching OrderItem
     *        attributes (`product_name`, `quantity`, `unit_price`, `line_total`, `notes`)
     * @param int|null $createdBy user ID creating the order (nullable for guest bookings)
     * @param string|null $idempotencyKey idempotency key (guest bookings)
     * @param bool $confirm whether to confirm the order and create a Delivery
     * @return Order the created order (refreshed from DB)
     * @throws Exception on validation or database failure
     * @throws \yii\base\InvalidConfigException
     */
    public function createOrder(
        array $orderAttributes,
        array $addresses,
        array $items,
        ?int $createdBy = null,
        ?string $idempotencyKey = null,
        bool $confirm = false
    ): Order {
        // --- Idempotency: return existing order when key already used ---
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $existing = Order::find()->where(['idempotency_key' => $idempotencyKey])->one();
            if ($existing !== null) {
                return Order::findOne($existing->id) ?? $existing;
            }
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            // --- Order ---
            $order = new Order();
            $order->setAttributes($orderAttributes, false);
            $order->customer_id = (int) $orderAttributes['customer_id'];
            $order->currency = $orderAttributes['currency'] ?? 'USD';
            $order->status = Order::STATUS_PENDING;
            $order->created_by = $createdBy;
            $order->idempotency_key = $idempotencyKey;
            $order->subtotal = $orderAttributes['subtotal'] ?? 0.0;
            $order->delivery_fee = $orderAttributes['delivery_fee'] ?? 0.0;
            $order->discount_amount = $orderAttributes['discount_amount'] ?? 0.0;
            $order->total_amount = $orderAttributes['total_amount'] ?? 0.0;
            $order->order_number = $this->generateOrderNumber();
            $order->tracking_number = $this->generateTrackingNumber();
            $order->notes = $orderAttributes['notes'] ?? null;
            // Payment responsibility: who pays the delivery fee (sender|recipient).
            // Defaults to 'sender' when not supplied.
            $order->payment_responsibility = $orderAttributes['payment_responsibility'] ?? Order::PAYMENT_RESPONSIBILITY_SENDER;

            if (!$order->save(false)) {
                throw new Exception('Order validation failed: ' . json_encode($order->getErrors()));
            }

            // --- Order status history (pending) ---
            $this->logOrderStatus((int) $order->id, null, Order::STATUS_PENDING, $createdBy, 'Order created');

            // --- Order addresses (pickup / delivery snapshots) ---
            foreach ($addresses as $idx => $addr) {
                $address = new OrderAddress();
                $address->setAttributes($addr, false);
                $address->order_id = $order->id;
                $address->address_type = $addr['address_type'] ?? OrderAddress::TYPE_PICKUP;
                if (!$address->save(false)) {
                    throw new Exception('Order address validation failed: ' . json_encode($address->getErrors()));
                }
            }

            // --- Order items ---
            $position = 1;
            foreach ($items as $item) {
                $orderItem = new OrderItem();
                $orderItem->setAttributes($item, false);
                $orderItem->order_id = $order->id;
                $orderItem->position = $position++;
                if (!$orderItem->save(false)) {
                    throw new Exception('Order item validation failed: ' . json_encode($orderItem->getErrors()));
                }
            }

            // --- Confirm: move to CONFIRMED and create Delivery (ready for dispatch) ---
            if ($confirm) {
                $order->status = Order::STATUS_CONFIRMED;
                if (!$order->save(false)) {
                    throw new Exception('Order confirm save failed: ' . json_encode($order->getErrors()));
                }
                $this->logOrderStatus(
                    (int) $order->id,
                    Order::STATUS_PENDING,
                    Order::STATUS_CONFIRMED,
                    $createdBy,
                    'Order confirmed'
                );

                $delivery = new Delivery();
                $delivery->order_id = $order->id;
                $delivery->delivery_code = $this->generateDeliveryCode();
                $delivery->status = Delivery::STATUS_READY_FOR_DISPATCH; // confirmed -> ready for dispatch queue
                $delivery->fee = (float) ($orderAttributes['delivery_fee'] ?? 0.0);
                $delivery->currency = $order->currency;
                $delivery->notes = $orderAttributes['notes'] ?? null;
                $delivery->created_by = $createdBy;
                if (!$delivery->save(false)) {
                    throw new Exception('Delivery creation failed: ' . json_encode($delivery->getErrors()));
                }
            }

            $transaction->commit();

            return Order::findOne($order->id) ?? $order;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    /**
     * Update the status of an order and append a status history row.
     */
    public function changeOrderStatus(int $orderId, int $newStatus, int $changedBy, ?string $note = null): void
    {
        $order = Order::findOne($orderId);
        if ($order === null) {
            throw new Exception("Order #{$orderId} not found.");
        }

        $oldStatus = (int) $order->status;
        if ($oldStatus === $newStatus) {
            return;
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $order->status = $newStatus;
            if (!$order->save(false)) {
                throw new Exception('Order status update failed: ' . json_encode($order->getErrors()));
            }
            $this->logOrderStatus($orderId, $oldStatus, $newStatus, $changedBy, $note ?? 'Status changed');
            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    /**
     * Append an order status history row.
     */
    private function logOrderStatus(
        int $orderId,
        ?int $oldStatus,
        int $newStatus,
        ?int $changedBy,
        ?string $note
    ): void {
        $history = new OrderStatusHistory();
        $history->order_id = $orderId;
        $history->old_status = $oldStatus;
        $history->new_status = $newStatus;
        $history->changed_by = $changedBy;
        $history->note = $note;
        $history->changed_at = gmdate('Y-m-d H:i:s');
        $history->save(false);
    }

    /**
     * Generate a unique order number: ORD + YYYYMMDD + 6 random digits.
     */
    private function generateOrderNumber(): string
    {
        $date = gmdate('Ymd');
        do {
            $number = $this->orderNumberPrefix . $date . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (Order::find()->andWhere(['order_number' => $number])->exists());

        return $number;
    }

    /**
     * Generate an unpredictable tracking number: TRK + YYYYMMDD + 8 hex chars.
     */
    private function generateTrackingNumber(): string
    {
        $date = gmdate('Ymd');
        do {
            $number = $this->trackingNumberPrefix . $date . bin2hex(random_bytes(4));
        } while (Order::find()->andWhere(['tracking_number' => $number])->exists());

        return $number;
    }

    /**
     * Generate a unique delivery code: DLV + YYYYMMDD + 6 random digits.
     */
    private function generateDeliveryCode(): string
    {
        $date = gmdate('Ymd');
        do {
            $code = 'DLV' . $date . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (Delivery::find()->andWhere(['delivery_code' => $code])->exists());

        return $code;
    }
}
