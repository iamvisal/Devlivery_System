<?php

declare(strict_types=1);

namespace app\tests\Services;

use Codeception\Test\Unit;
use common\enums\PaymentMethod;
use common\enums\PaymentStatus;
use common\exceptions\ServiceException;
use common\services\CustomerService;
use common\services\OrderService;
use common\services\PaymentService;
use common\services\UserService;

final class PaymentServiceTest extends Unit
{
    public function testOnePaymentPerOrderMethodsAndLifecycleTransitions(): void
    {
        $suffix = bin2hex(random_bytes(3));
        $actor = (new UserService())->create([
            'username' => 'pay_actor_' . $suffix,
            'email' => 'pay_actor_' . $suffix . '@example.com',
            'full_name' => 'Cashier',
        ], 'admin', 'Secret@123');
        $customer = (new CustomerService())->create(['customer_name' => 'Pay Client']);
        $order = (new OrderService())->create(
            ['customer_id' => (int) $customer->id, 'delivery_fee' => 2.50],
            [['item_name' => 'Item', 'quantity' => 2, 'unit_price' => 10.00]],
            ['delivery' => ['full_address' => 'St 1']],
            PaymentMethod::CASH,
            (int) $actor->id,
        );

        $paySvc = new PaymentService();
        $payment = $order->payment;
        self::assertNotNull($payment);
        self::assertSame(PaymentStatus::PENDING, $payment->payment_status);
        self::assertSame('22.50', $payment->amount);

        // Duplicate payment creation rejected
        try {
            $paySvc->createForOrder($order, PaymentMethod::COD);
            self::fail('Duplicate payment must be rejected');
        } catch (ServiceException $e) {
            self::assertStringContainsString('already has a payment', $e->getMessage());
        }

        // Invalid payment method rejected
        try {
            $paySvc->updateMethod($payment, 'crypto');
            self::fail('Invalid payment method must be rejected');
        } catch (ServiceException $e) {
            self::assertStringContainsString('Invalid payment method', $e->getMessage());
        }

        // Valid method change while pending
        $paySvc->updateMethod($payment, PaymentMethod::COD);
        self::assertSame(PaymentMethod::COD, $payment->payment_method);

        // Invalid jump pending -> refunded
        try {
            $paySvc->refund($payment, (int) $actor->id);
            self::fail('Pending payment cannot be refunded directly');
        } catch (ServiceException $e) {
            self::assertStringContainsString('Only a paid payment', $e->getMessage());
        }

        // pending -> paid
        $paySvc->markPaid($payment, (int) $actor->id, 'Cash collected');
        self::assertSame(PaymentStatus::PAID, $payment->payment_status);
        self::assertSame((int) $actor->id, (int) $payment->received_by);
        self::assertNotNull($payment->paid_at);

        // Method change blocked after paid
        try {
            $paySvc->updateMethod($payment, PaymentMethod::CASH);
            self::fail('Method change must be blocked after payment');
        } catch (ServiceException $e) {
            self::assertStringContainsString('while the payment is pending', $e->getMessage());
        }

        // paid -> refunded
        $paySvc->refund($payment, (int) $actor->id, 'Order returned');
        self::assertSame(PaymentStatus::REFUNDED, $payment->payment_status);

        // Terminal refunded -> paid rejected
        $this->expectException(ServiceException::class);
        $paySvc->markPaid($payment, (int) $actor->id);
    }
}
