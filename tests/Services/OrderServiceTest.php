<?php

declare(strict_types=1);

namespace app\tests\Services;

use Codeception\Test\Unit;
use common\enums\OrderStatus;
use common\enums\PaymentStatus;
use common\exceptions\ServiceException;
use common\models\Order;
use common\services\CustomerService;
use common\services\DeliveryService;
use common\services\OrderService;
use common\services\UserService;

final class OrderServiceTest extends Unit
{
    private function createFixture(): array
    {
        $actor = (new UserService())->create([
            'username' => 'ord_actor_' . bin2hex(random_bytes(3)),
            'email' => 'ord_' . bin2hex(random_bytes(3)) . '@example.com',
            'full_name' => 'Order Actor',
        ], 'admin', 'Secret@123');

        $customer = (new CustomerService())->create([
            'customer_name' => 'Order Customer',
        ]);

        return [$actor, $customer];
    }

    public function testCreateComputesExactTotalWithoutTaxOrDiscount(): void
    {
        [$actor, $customer] = $this->createFixture();
        $service = new OrderService();

        $order = $service->create(
            ['customer_id' => (int) $customer->id, 'delivery_fee' => 3.75, 'notes' => 'Fragile'],
            [
                ['item_name' => 'Widget A', 'quantity' => 3, 'unit_price' => 12.50], // 37.50
                ['item_name' => 'Widget B', 'quantity' => 2, 'unit_price' => 4.25],  // 8.50
            ],
            [
                'pickup' => ['full_address' => 'Warehouse 1'],
                'delivery' => ['full_address' => 'Client Road 9'],
            ],
            'cod',
            (int) $actor->id,
        );

        // 37.50 + 8.50 + 3.75 = 49.75
        self::assertSame('49.75', $order->total_amount);
        self::assertSame(OrderStatus::PENDING, $order->status);
        self::assertNotEmpty($order->tracking_number);
        self::assertNotNull($order->payment);
        self::assertSame('49.75', $order->payment->amount);
        self::assertSame('cod', $order->payment->payment_method);
        self::assertSame(PaymentStatus::PENDING, $order->payment->payment_status);
        self::assertCount(1, $order->statusHistory);
    }

    public function testUpdateRecomputesTotalAndPendingPayment(): void
    {
        [$actor, $customer] = $this->createFixture();
        $service = new OrderService();

        $order = $service->create(
            ['customer_id' => (int) $customer->id, 'delivery_fee' => 2.00],
            [['item_name' => 'Item 1', 'quantity' => 1, 'unit_price' => 10.00]],
            ['delivery' => ['full_address' => 'Addr 1']],
            'cash',
            (int) $actor->id,
        );
        self::assertSame('12.00', $order->total_amount);

        $updated = $service->update(
            $order,
            ['delivery_fee' => 5.00],
            [['item_name' => 'Item 1', 'quantity' => 2, 'unit_price' => 15.00]],
            ['delivery' => ['full_address' => 'Addr 2']],
        );

        self::assertSame('35.00', $updated->total_amount);
        $updated->payment->refresh();
        self::assertSame('35.00', $updated->payment->amount);
    }

    public function testAllowedAndDisallowedOrderTransitions(): void
    {
        [$actor, $customer] = $this->createFixture();
        $service = new OrderService();

        $order = $service->create(
            ['customer_id' => (int) $customer->id, 'delivery_fee' => 1.00],
            [['item_name' => 'Item', 'quantity' => 1, 'unit_price' => 5.00]],
            ['delivery' => ['full_address' => 'Addr']],
            'cash',
            (int) $actor->id,
        );

        // Invalid jump pending -> dispatched
        try {
            $service->transition($order, OrderStatus::DISPATCHED, (int) $actor->id);
            self::fail('Expected ServiceException for pending -> dispatched');
        } catch (ServiceException $e) {
            self::assertStringContainsString('cannot change', $e->getMessage());
        }

        $service->transition($order, OrderStatus::CONFIRMED, (int) $actor->id);
        $service->transition($order, OrderStatus::PROCESSING, (int) $actor->id);
        $service->transition($order, OrderStatus::DISPATCHED, (int) $actor->id);
        $service->transition($order, OrderStatus::COMPLETED, (int) $actor->id);
        self::assertSame(OrderStatus::COMPLETED, $order->status);

        // Terminal state blocks further transitions
        $this->expectException(ServiceException::class);
        $service->transition($order, OrderStatus::CANCELLED, (int) $actor->id);
    }

    public function testCancelBlockedOnceDeliveryExists(): void
    {
        [$actor, $customer] = $this->createFixture();
        $service = new OrderService();

        $order = $service->create(
            ['customer_id' => (int) $customer->id, 'delivery_fee' => 1.00],
            [['item_name' => 'Item', 'quantity' => 1, 'unit_price' => 5.00]],
            ['delivery' => ['full_address' => 'Addr']],
            'cash',
            (int) $actor->id,
        );
        $service->transition($order, OrderStatus::CONFIRMED, (int) $actor->id);
        (new DeliveryService())->createForOrder($order, null, null, (int) $actor->id);

        $this->expectException(ServiceException::class);
        $service->transition($order, OrderStatus::CANCELLED, (int) $actor->id);
    }
}
