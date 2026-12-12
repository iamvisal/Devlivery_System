<?php

declare(strict_types=1);

namespace app\tests\Services;

use Codeception\Test\Unit;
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

final class DeliveryAssignmentServiceTest extends Unit
{
    public function testFleetOneToOneConstraintsAndDeliveryAssignmentRules(): void
    {
        $suffix = bin2hex(random_bytes(3));
        $actor = (new UserService())->create([
            'username' => 'flt_actor_' . $suffix,
            'email' => 'flt_actor_' . $suffix . '@example.com',
            'full_name' => 'Fleet Admin',
        ], 'admin', 'Secret@123');

        $driverSvc = new DriverService();
        $vehicleSvc = new VehicleService();

        $d1 = $driverSvc->create([
            'username' => 'flt_d1_' . $suffix,
            'email' => 'flt_d1_' . $suffix . '@example.com',
            'full_name' => 'Driver One',
            'password' => 'Secret@123',
            'license_number' => 'L1-' . $suffix,
            'availability_status' => DriverAvailability::AVAILABLE,
        ]);
        $d2 = $driverSvc->create([
            'username' => 'flt_d2_' . $suffix,
            'email' => 'flt_d2_' . $suffix . '@example.com',
            'full_name' => 'Driver Two',
            'password' => 'Secret@123',
            'license_number' => 'L2-' . $suffix,
            'availability_status' => DriverAvailability::AVAILABLE,
        ]);

        $v1 = $vehicleSvc->create(['plate_number' => 'P1-' . $suffix, 'vehicle_type' => 'Van', 'status' => VehicleStatus::AVAILABLE]);
        $v2 = $vehicleSvc->create(['plate_number' => 'P2-' . $suffix, 'vehicle_type' => 'Bike', 'status' => VehicleStatus::AVAILABLE]);

        $pair1 = $driverSvc->assignVehicle((int) $d1->id, (int) $v1->id);

        // Idempotent same-pair call returns existing assignment
        $pair1Again = $driverSvc->assignVehicle((int) $d1->id, (int) $v1->id);
        self::assertSame((int) $pair1->id, (int) $pair1Again->id);

        // One active vehicle per driver
        try {
            $driverSvc->assignVehicle((int) $d1->id, (int) $v2->id);
            self::fail('Driver must not receive a second active vehicle');
        } catch (ServiceException $e) {
            self::assertStringContainsString('already has an active vehicle', $e->getMessage());
        }

        // One active driver per vehicle
        try {
            $driverSvc->assignVehicle((int) $d2->id, (int) $v1->id);
            self::fail('Vehicle must not be assigned to a second active driver');
        } catch (ServiceException $e) {
            self::assertStringContainsString('already assigned to another driver', $e->getMessage());
        }

        // Delivery assignment requires matching active fleet pairing
        $customer = (new CustomerService())->create(['customer_name' => 'Assign Client']);
        $order = (new OrderService())->create(
            ['customer_id' => (int) $customer->id, 'delivery_fee' => 2.00],
            [['item_name' => 'Pkg', 'quantity' => 1, 'unit_price' => 10.00]],
            ['delivery' => ['full_address' => 'Rd 1']],
            'cash',
            (int) $actor->id,
        );
        (new OrderService())->transition($order, OrderStatus::CONFIRMED, (int) $actor->id);
        $delivery = (new DeliveryService())->createForOrder($order, null, null, (int) $actor->id);

        $assignSvc = new DeliveryAssignmentService();
        try {
            $assignSvc->assign($delivery, (int) $d2->id, (int) $v2->id, (int) $actor->id);
            self::fail('Delivery assignment must require prior fleet assignment');
        } catch (ServiceException $e) {
            self::assertStringContainsString('Driver-Vehicle page first', $e->getMessage());
        }

        // Link d2 <-> v2, assign delivery to d1+v1, then reassign to d2+v2
        $driverSvc->assignVehicle((int) $d2->id, (int) $v2->id);
        $a1 = $assignSvc->assign($delivery, (int) $d1->id, (int) $v1->id, (int) $actor->id);
        $a2 = $assignSvc->assign($delivery, (int) $d2->id, (int) $v2->id, (int) $actor->id);

        $a1->refresh();
        self::assertNotNull($a1->unassigned_at, 'Previous delivery assignment closed on reassignment');
        self::assertNull($a2->unassigned_at);
        $order->refresh();
        self::assertSame(OrderStatus::DISPATCHED, $order->status);

        // Unassigning fleet restores vehicle status
        $driverSvc->unassignVehicle($pair1);
        $v1->refresh();
        self::assertSame(VehicleStatus::AVAILABLE, $v1->status);
    }
}
