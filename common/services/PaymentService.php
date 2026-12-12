<?php

declare(strict_types=1);

namespace common\services;

use common\enums\PaymentMethod;
use common\enums\PaymentStatus;
use common\exceptions\ServiceException;
use common\exceptions\ValidationException;
use common\models\Order;
use common\models\Payment;
use Yii;

/**
 * One payment per order. Payment lifecycle: pending -> paid -> refunded.
 */
class PaymentService
{
    /**
     * Creates the pending payment row. The caller is expected to own the
     * surrounding order-creation transaction.
     */
    public function createForOrder(Order $order, string $method): Payment
    {
        if (!in_array($method, PaymentMethod::values(), true)) {
            throw new ServiceException('Invalid payment method.');
        }
        if ($order->getPayment()->exists()) {
            throw new ServiceException('This order already has a payment record.');
        }

        $payment = new Payment();
        $payment->order_id = (int) $order->id;
        $payment->amount = $order->total_amount;
        $payment->payment_method = $method;
        $payment->payment_status = PaymentStatus::PENDING;

        if (!$payment->validate()) {
            throw ValidationException::fromModel($payment);
        }
        $payment->save(false);

        (new AuditLogService())->log('payment.create', 'payment', (int) $payment->id, null, [
            'order_id' => (int) $order->id,
            'amount' => $payment->amount,
            'method' => $payment->payment_method,
        ]);

        return $payment;
    }

    public function markPaid(Payment $payment, int $actorId, ?string $remarks = null): Payment
    {
        if (!PaymentStatus::canTransition($payment->payment_status, PaymentStatus::PAID)) {
            throw new ServiceException('Only a pending payment can be marked as paid.');
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $old = $payment->payment_status;
            $payment->payment_status = PaymentStatus::PAID;
            $payment->received_by = $actorId;
            $payment->paid_at = gmdate('Y-m-d H:i:s');
            if ($remarks !== null) {
                $payment->remarks = $remarks;
            }
            $payment->save(false, ['payment_status', 'received_by', 'paid_at', 'remarks', 'updated_at']);

            (new AuditLogService())->log('payment.paid', 'payment', (int) $payment->id, ['payment_status' => $old], [
                'payment_status' => $payment->payment_status,
                'paid_at' => $payment->paid_at,
                'received_by' => $actorId,
            ]);

            $order = $payment->order;
            if ($order !== null) {
                (new NotificationService())->notifyRoles(
                    ['super_admin', 'admin', 'staff'],
                    'Payment received for ' . $order->order_number,
                    sprintf('Payment of %s was marked as paid.', $payment->amount),
                    \common\enums\NotificationType::PAYMENT,
                    $actorId,
                );
            }

            $transaction->commit();
            return $payment;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function refund(Payment $payment, int $actorId, ?string $remarks = null): Payment
    {
        if (!PaymentStatus::canTransition($payment->payment_status, PaymentStatus::REFUNDED)) {
            throw new ServiceException('Only a paid payment can be refunded.');
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $old = $payment->payment_status;
            $payment->payment_status = PaymentStatus::REFUNDED;
            if ($remarks !== null) {
                $payment->remarks = $remarks;
            }
            $payment->save(false, ['payment_status', 'remarks', 'updated_at']);

            (new AuditLogService())->log('payment.refunded', 'payment', (int) $payment->id, ['payment_status' => $old], [
                'payment_status' => $payment->payment_status,
                'remarks' => $remarks,
            ]);

            $transaction->commit();
            return $payment;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function updateMethod(Payment $payment, string $method): Payment
    {
        if ($payment->payment_status !== PaymentStatus::PENDING) {
            throw new ServiceException('The payment method can only be changed while the payment is pending.');
        }
        if (!in_array($method, PaymentMethod::values(), true)) {
            throw new ServiceException('Invalid payment method.');
        }
        $old = $payment->payment_method;
        $payment->payment_method = $method;
        $payment->save(false, ['payment_method', 'updated_at']);
        (new AuditLogService())->log('payment.method', 'payment', (int) $payment->id, ['payment_method' => $old], ['payment_method' => $method]);
        return $payment;
    }
}
