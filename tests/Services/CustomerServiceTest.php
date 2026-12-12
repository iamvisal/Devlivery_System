<?php

declare(strict_types=1);

namespace app\tests\Services;

use Codeception\Test\Unit;
use common\exceptions\ServiceException;
use common\models\AuditLog;
use common\models\Customer;
use common\models\CustomerAddress;
use common\services\CustomerService;
use common\services\OrderService;
use common\services\UserService;

final class CustomerServiceTest extends Unit
{
    public function testCreateWithAddressesAndContacts(): void
    {
        $service = new CustomerService();
        $customer = $service->create(
            [
                'customer_name' => 'Acme Logistics',
                'phone' => '012999888',
                'email' => 'acme@example.com',
                'notes' => 'Priority client',
            ],
            [
                ['label' => 'HQ', 'address' => '100 Norodom Blvd', 'is_default' => 1],
                ['label' => 'Warehouse', 'address' => '200 Mao Tse Tung', 'is_default' => 0],
            ],
            [
                ['contact_name' => 'Sokha', 'phone' => '012111222', 'relationship' => 'Manager'],
            ],
        );

        self::assertNotNull($customer->id);
        self::assertStringStartsWith('CUS-', $customer->customer_code);
        self::assertCount(2, $customer->addresses);
        self::assertCount(1, $customer->contacts);
        self::assertSame('HQ', $customer->getDefaultAddress()?->label);

        $audit = AuditLog::findOne(['action' => 'customer.create', 'entity_id' => $customer->id]);
        self::assertNotNull($audit);
    }

    public function testDefaultAddressSwitchingAndDeletionFallback(): void
    {
        $service = new CustomerService();
        $customer = $service->create(['customer_name' => 'Address Switch Co']);

        $addr1 = $service->addAddress($customer, ['label' => 'A1', 'address' => 'Street 1', 'is_default' => 0]);
        self::assertSame(1, (int) $addr1->is_default, 'First address automatically becomes default.');

        $addr2 = $service->addAddress($customer, ['label' => 'A2', 'address' => 'Street 2', 'is_default' => 1]);
        $addr1->refresh();
        self::assertSame(0, (int) $addr1->is_default);
        self::assertSame(1, (int) $addr2->is_default);

        $service->deleteAddress($addr2);
        $addr1->refresh();
        self::assertSame(1, (int) $addr1->is_default, 'Remaining address is promoted to default.');
    }

    public function testSoftDeleteBlockedWhenOrdersExist(): void
    {
        $user = (new UserService())->create([
            'username' => 'cust_tester',
            'email' => 'cust_tester@example.com',
            'full_name' => 'Cust Tester',
        ], 'staff', 'Secret@123');

        $service = new CustomerService();
        $c1 = $service->create(['customer_name' => 'No Orders Ltd']);
        $service->softDelete($c1);
        $c1->refresh();
        self::assertNotNull($c1->deleted_at);
        self::assertNull(Customer::findActive()->andWhere(['id' => $c1->id])->one());

        $c2 = $service->create(['customer_name' => 'Has Orders Ltd']);
        (new OrderService())->create(
            ['customer_id' => (int) $c2->id, 'delivery_fee' => 1.00],
            [['item_name' => 'Box', 'quantity' => 1, 'unit_price' => 5.00]],
            ['delivery' => ['full_address' => '123 Street']],
            'cash',
            (int) $user->id,
        );

        $this->expectException(ServiceException::class);
        $service->softDelete($c2);
    }
}
