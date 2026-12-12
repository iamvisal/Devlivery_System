<?php

declare(strict_types=1);

namespace backend\models;

use common\enums\PaymentMethod;
use common\models\Customer;
use common\models\Order;
use common\services\OrderService;
use yii\base\Model;

/**
 * Complex order create/edit form (order + items + addresses).
 */
class OrderForm extends Model
{
    public string $customer_id = '';
    public string $delivery_fee = '0.00';
    public string $notes = '';
    public string $payment_method = PaymentMethod::CASH;

    public array $items = [];

    public string $pickup_address = '';
    public string $pickup_recipient = '';
    public string $pickup_phone = '';

    public string $delivery_address = '';
    public string $delivery_recipient = '';
    public string $delivery_phone = '';
    public string $delivery_latitude = '';
    public string $delivery_longitude = '';

    public function rules(): array
    {
        return [
            [['customer_id', 'delivery_address'], 'required'],
            [['customer_id'], 'integer'],
            [['customer_id'], 'exist', 'targetClass' => Customer::class, 'targetAttribute' => 'id', 'filter' => ['deleted_at' => null]],
            [['delivery_fee'], 'number', 'min' => 0],
            [['notes'], 'string'],
            [['payment_method'], 'in', 'range' => PaymentMethod::values()],
            [['pickup_address', 'pickup_recipient'], 'string', 'max' => 255],
            [['pickup_phone', 'delivery_phone'], 'string', 'max' => 30],
            [['delivery_recipient'], 'string', 'max' => 150],
            [['delivery_address'], 'string'],
            [['delivery_latitude', 'delivery_longitude'], 'number'],
            [['delivery_latitude'], 'number', 'min' => -90, 'max' => 90],
            [['delivery_longitude'], 'number', 'min' => -180, 'max' => 180],
            [['items'], 'validateItems'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'customer_id' => 'Customer',
            'delivery_fee' => 'Delivery fee',
            'payment_method' => 'Payment method',
            'notes' => 'Order notes',
            'pickup_address' => 'Pickup address',
            'pickup_recipient' => 'Pickup contact',
            'pickup_phone' => 'Pickup phone',
            'delivery_address' => 'Delivery address',
            'delivery_recipient' => 'Recipient name',
            'delivery_phone' => 'Recipient phone',
            'delivery_latitude' => 'Delivery latitude',
            'delivery_longitude' => 'Delivery longitude',
        ];
    }

    public function validateItems(string $attribute): void
    {
        $valid = 0;
        foreach ($this->items as $index => $item) {
            $name = trim((string) ($item['item_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $quantity = (int) ($item['quantity'] ?? 0);
            $price = $item['unit_price'] ?? '';
            if ($quantity < 1) {
                $this->addError("items[{$index}][quantity]", 'Quantity must be at least 1.');
                continue;
            }
            if (!is_numeric($price) || (float) $price < 0) {
                $this->addError("items[{$index}][unit_price]", 'Unit price must be zero or more.');
                continue;
            }
            $valid++;
        }

        if ($valid === 0) {
            $this->addError($attribute, 'Add at least one complete order item.');
        }
    }

    public function initFromOrder(Order $order): void
    {
        $this->customer_id = (string) $order->customer_id;
        $this->delivery_fee = (string) $order->delivery_fee;
        $this->notes = (string) $order->notes;
        $this->payment_method = $order->payment?->payment_method ?? PaymentMethod::CASH;

        $this->items = [];
        foreach ($order->items as $item) {
            $this->items[] = [
                'item_name' => $item->item_name,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ];
        }
        if ($this->items === []) {
            $this->items = [['item_name' => '', 'quantity' => 1, 'unit_price' => '0.00']];
        }

        foreach ($order->addresses as $address) {
            if ($address->address_type === 'pickup') {
                $this->pickup_address = $address->full_address;
                $this->pickup_recipient = (string) $address->recipient_name;
                $this->pickup_phone = (string) $address->recipient_phone;
            } else {
                $this->delivery_address = $address->full_address;
                $this->delivery_recipient = (string) $address->recipient_name;
                $this->delivery_phone = (string) $address->recipient_phone;
                $this->delivery_latitude = (string) $address->latitude;
                $this->delivery_longitude = (string) $address->longitude;
            }
        }
    }

    public function create(int $actorId): Order
    {
        return (new OrderService())->create(
            [
                'customer_id' => $this->customer_id,
                'delivery_fee' => $this->delivery_fee,
                'notes' => $this->notes,
            ],
            $this->normalisedItems(),
            $this->addressPayload(),
            $this->payment_method,
            $actorId,
        );
    }

    public function update(Order $order): Order
    {
        return (new OrderService())->update(
            $order,
            [
                'customer_id' => $this->customer_id,
                'delivery_fee' => $this->delivery_fee,
                'notes' => $this->notes,
            ],
            $this->normalisedItems(),
            $this->addressPayload(),
        );
    }

    private function normalisedItems(): array
    {
        $result = [];
        foreach ($this->items as $item) {
            if (trim((string) ($item['item_name'] ?? '')) === '') {
                continue;
            }
            $result[] = [
                'item_name' => trim((string) $item['item_name']),
                'quantity' => (int) ($item['quantity'] ?? 1),
                'unit_price' => (string) ($item['unit_price'] ?? '0'),
            ];
        }
        return $result;
    }

    private function addressPayload(): array
    {
        return [
            'pickup' => [
                'full_address' => $this->pickup_address,
                'recipient_name' => $this->pickup_recipient,
                'recipient_phone' => $this->pickup_phone,
            ],
            'delivery' => [
                'full_address' => $this->delivery_address,
                'recipient_name' => $this->delivery_recipient,
                'recipient_phone' => $this->delivery_phone,
                'latitude' => $this->delivery_latitude !== '' ? $this->delivery_latitude : null,
                'longitude' => $this->delivery_longitude !== '' ? $this->delivery_longitude : null,
            ],
        ];
    }
}
