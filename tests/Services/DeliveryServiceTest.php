<?php

declare(strict_types=1);

namespace app\tests\Services;

use Codeception\Test\Unit;
use common\enums\DeliveryStatus;
use common\enums\DriverAvailability;
use common\enums\OrderStatus;
use common\enums\VehicleStatus;
use common\exceptions\ServiceException;
use common\services\CustomerService;
use common\services\DeliveryAssignmentService;
use common\services\DeliveryService;
use common\services\DriverService;
use common\services\OrderService;
use common\services\UserService;
use common\services\VehicleService;

final class DeliveryServiceTest extends Unit
{
    private function setupAssignedDelivery(): array
    {
        $suffix = bin2hex(random_bytes(3));
        $actor = (new UserService())->create([
            'username' => 'del_actor_' . $suffix,
            'email' => 'del_actor_' . $suffix . '@example.com',
            'full_name' => 'Dispatcher',
        ], 'admin', 'Secret@123');

        $driver = (new DriverService())->create([
            'username' => 'del_drv_' . $suffix,
            'email' => 'del_drv_' . $suffix . '@example.com',
            'full_name' => 'Driver Test',
            'password' => 'Secret@123',
            'license_number' => 'LIC-' . $suffix,
            'license_expiry' => '2029-12-31',
            'availability_status' => DriverAvailability::AVAILABLE,
        ]);

        $vehicle = (new VehicleService())->create([
            'plate_number' => 'PLT-' . $suffix,
            'vehicle_type' => 'Van',
            'status' => VehicleStatus::AVAILABLE,
        ]);

        (new DriverService())->assignVehicle((int) $driver->id, (int) $vehicle->id);

        $customer = (new CustomerService())->create(['customer_name' => 'Delivery Client']);
        $order = (new OrderService())->create(
            ['customer_id' => (int) $customer->id, 'delivery_fee' => 2.00],
            [['item_name' => 'Box', 'quantity' => 1, 'unit_price' => 10.00]],
            ['delivery' => ['full_address' => 'Drop Rd']],
            'cash',
            (int) $actor->id,
        );
        (new OrderService())->transition($order, OrderStatus::CONFIRMED, (int) $actor->id);

        $delivery = (new DeliveryService())->createForOrder($order, null, 'Note', (int) $actor->id);
        (new DeliveryAssignmentService())->assign($delivery, (int) $driver->id, (int) $vehicle->id, (int) $actor->id);
        $delivery->refresh();

        return [$actor, $driver, $vehicle, $order, $delivery];
    }

    public function testCreateRequiresConfirmedOrderAndOnePerOrder(): void
    {
        $suffix = bin2hex(random_bytes(3));
        $actor = (new UserService())->create([
            'username' => 'ord_req_' . $suffix,
            'email' => 'ord_req_' . $suffix . '@example.com',
            'full_name' => 'Dispatcher',
        ], 'admin', 'Secret@123');
        $customer = (new CustomerService())->create(['customer_name' => 'Req Client']);
        $order = (new OrderService())->create(
            ['customer_id' => (int) $customer->id, 'delivery_fee' => 1.00],
            [['item_name' => 'Box', 'quantity' => 1, 'unit_price' => 5.00]],
            ['delivery' => ['full_address' => 'Drop Rd']],
            'cash',
            (int) $actor->id,
        );

        $delSvc = new DeliveryService();
        try {
            $delSvc->createForOrder($order, null, null, (int) $actor->id);
            self::fail('Pending order must not allow delivery creation');
        } catch (ServiceException $e) {
            self::assertStringContainsString('Confirm', $e->getMessage());
        }

        (new OrderService())->transition($order, OrderStatus::CONFIRMED, (int) $actor->id);
        $delSvc->createForOrder($order, null, null, (int) $actor->id);

        $this->expectException(ServiceException::class);
        $delSvc->createForOrder($order, null, null, (int) $actor->id);
    }

    public function testSuccessfulDeliveryLifecycleCompletesOrderAndReleasesResources(): void
    {
        [$actor, $driver, $vehicle, $order, $delivery] = $this->setupAssignedDelivery();
        $service = new DeliveryService();

        self::assertSame(DeliveryStatus::ASSIGNED, $delivery->status);

        // Invalid skip: assigned -> delivered
        try {
            $service->transition($delivery, DeliveryStatus::DELIVERED, (int) $actor->id);
            self::fail('Expected exception for assigned -> delivered');
        } catch (ServiceException $e) {
            self::assertStringContainsString('cannot change', $e->getMessage());
        }

        $service->transition($delivery, DeliveryStatus::PICKED_UP, (int) $actor->id, 'Picked');
        self::assertNotNull($delivery->picked_up_at);

        $service->transition($delivery, DeliveryStatus::IN_TRANSIT, (int) $actor->id, 'En route');
        $service->transition($delivery, DeliveryStatus::DELIVERED, (int) $actor->id, 'Handed over');

        $delivery->refresh();
        $order->refresh();
        $driver->refresh();
        $vehicle->refresh();

        self::assertSame(DeliveryStatus::DELIVERED, $delivery->status);
        self::assertNotNull($delivery->delivered_at);
        self::assertSame(OrderStatus::COMPLETED, $order->status);
        self::assertSame(DriverAvailability::AVAILABLE, $driver->availability_status);
        self::assertSame(VehicleStatus::AVAILABLE, $vehicle->status);
        self::assertNull($delivery->activeAssignment);

        // Returned from delivered is allowed, then terminal
        $service->transition($delivery, DeliveryStatus::RETURNED, (int) $actor->id, 'Customer returned');
        $this->expectException(ServiceException::class);
        $service->transition($delivery, DeliveryStatus::DELIVERED, (int) $actor->id);
    }

    public function testFailureRetryAndAttemptNumbering(): void
    {
        [$actor, $driver, $vehicle, $order, $delivery] = $this->setupAssignedDelivery();
        $service = new DeliveryService();

        // Missing failure reason rejected
        try {
            $service->transition($delivery, DeliveryStatus::FAILED, (int) $actor->id, null, '');
            self::fail('Expected failure reason requirement');
        } catch (ServiceException $e) {
            self::assertStringContainsString('failure reason', $e->getMessage());
        }

        // First attempt fails
        $service->transition($delivery, DeliveryStatus::FAILED, (int) $actor->id, 'Nobody home', 'Recipient absent');
        $driver->refresh();
        $vehicle->refresh();
        self::assertSame(DriverAvailability::AVAILABLE, $driver->availability_status);
        self::assertSame(VehicleStatus::AVAILABLE, $vehicle->status);
        self::assertCount(1, $delivery->attempts);
        self::assertSame(1, (int) $delivery->attempts[0]->attempt_number);

        // Retry via assignment service
        (new DeliveryAssignmentService())->assign($delivery, (int) $driver->id, (int) $vehicle->id, (int) $actor->id);
        $delivery->refresh();
        self::assertSame(DeliveryStatus::ASSIGNED, $delivery->status);

        // Second attempt fails -> attempt #2 -> returned terminal
        $service->transition($delivery, DeliveryStatus::PICKED_UP, (int) $actor->id);
        $service->transition($delivery, DeliveryStatus::FAILED, (int) $actor->id, 'Refused', 'Customer refused');
        $delivery->refresh();
        self::assertCount(2, $delivery->attempts);
        self::assertSame(2, (int) $delivery->attempts[1]->attempt_number);

        $service->transition($delivery, DeliveryStatus::RETURNED, (int) $actor->id, 'Back to warehouse');
        $this->expectException(ServiceException::class);
        $service->transition($delivery, DeliveryStatus::FAILED, (int) $actor->id, null, 'retry');
    }
}
