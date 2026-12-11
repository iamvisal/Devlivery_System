<?php

declare(strict_types=1);

namespace app\tests\Unit\Services;

use common\models\Customer;
use common\models\Order;
use common\services\GuestAccessService;
use common\services\OrderService;
use Yii;

/**
 * Tests for guest booking: idempotent order creation and guest access tokens.
 */
final class GuestBookingServiceTest extends \Codeception\Test\Unit
{
    /** @var \Codeception\Scenario $scenario */
    protected $scenario;

    public function testIdempotentOrderCreationReturnsSameOrder(): void
    {
        $service = Yii::createObject(OrderService::class);

        $customer = Customer::find()->where(['customer_type' => Customer::CUSTOMER_TYPE_GUEST])->one();
        if ($customer === null) {
            $customer = new Customer();
            $customer->customer_code = 'TEST' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $customer->customer_type = Customer::CUSTOMER_TYPE_GUEST;
            $customer->name = 'Test Guest';
            $customer->phone = '+855100000000';
            $customer->status = Customer::STATUS_ACTIVE;
            $customer->created_by = null;
            $customer->save(false);
        }

        $key = 'test-idem-' . uniqid('', true);
        $attrs = [
            'customer_id' => (int) $customer->id,
            'currency' => 'USD',
            'subtotal' => 5.00,
            'delivery_fee' => 2.50,
            'total_amount' => 7.50,
            'notes' => 'Idempotency test',
        ];
        $addresses = [
            ['address_type' => 'pickup', 'recipient_name' => 'Test', 'address_text' => 'Pickup addr'],
            ['address_type' => 'delivery', 'recipient_name' => 'Test', 'address_text' => 'Dropoff addr'],
        ];
        $items = [['product_name' => 'Test item', 'quantity' => 1, 'unit_price' => 7.50, 'line_total' => 7.50]];

        $order1 = $service->createOrder($attrs, $addresses, $items, null, $key, false);
        $order2 = $service->createOrder($attrs, $addresses, $items, null, $key, false);

        verify($order1->id)->equals($order2->id);
        verify($order1->idempotency_key)->equals($key);
        verify($order1->created_by)->null();
    }

    public function testGuestAccessTokenIssueAndRedeem(): void
    {
        $order = Order::find()->where(['idempotency_key' => null])->one();
        if ($order === null) {
            $customer = Customer::find()->where(['customer_type' => Customer::CUSTOMER_TYPE_GUEST])->one();
            if ($customer === null) {
                $customer = new Customer();
                $customer->customer_code = 'TEST' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $customer->customer_type = Customer::CUSTOMER_TYPE_GUEST;
                $customer->name = 'Test Guest 2';
                $customer->phone = '+855100000001';
                $customer->status = Customer::STATUS_ACTIVE;
                $customer->created_by = null;
                $customer->save(false);
            }
            $order = new Order();
            $order->order_number = 'TEST' . uniqid();
            $order->tracking_number = 'TRKTEST' . uniqid('', true);
            $order->customer_id = (int) $customer->id;
            $order->status = Order::STATUS_PENDING;
            $order->currency = 'USD';
            $order->created_by = null;
            $order->total_amount = 1.00;
            $order->save(false);
        }

        $guestAccess = Yii::createObject(GuestAccessService::class);

        $issued = $guestAccess->issueToken((int) $order->id);
        verify(array_key_exists('token', $issued))->true();
        verify(array_key_exists('expires_at', $issued))->true();
        verify(is_string($issued['token']))->true();

        $redeemed = $guestAccess->redeemToken($issued['token']);
        verify($redeemed['authorized'])->true();
        verify($redeemed['order_id'])->equals((int) $order->id);

        verify($guestAccess->sessionAuthorizes((int) $order->id))->true();
        verify($guestAccess->authorizedOrderId())->equals((int) $order->id);

        $invalidOk = false;
        try {
            $guestAccess->redeemToken('invalid-token-that-does-not-exist');
        } catch (\yii\base\InvalidCallException $e) {
            $invalidOk = true;
        }
        verify($invalidOk)->true();

        $revoked = $guestAccess->revokeOrder((int) $order->id);
        verify($revoked)->greaterThanOrEqual(1);
        verify($guestAccess->sessionAuthorizes((int) $order->id))->false();
    }

    public function testCustomerTypeConstants(): void
    {
        verify(Customer::CUSTOMER_TYPE_GUEST)->equals('guest');
        verify(Customer::CUSTOMER_TYPE_REGISTERED)->equals('registered');
        verify(array_key_exists('guest', Customer::CUSTOMER_TYPE_MAP))->true();
        verify(array_key_exists('registered', Customer::CUSTOMER_TYPE_MAP))->true();
    }
}
