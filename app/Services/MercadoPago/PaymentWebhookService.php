<?php

namespace App\Services\MercadoPago;

use App\Contracts\MercadoPagoGateway;
use App\Enums\OrderStatus;
use App\Mail\OrderNeedsReview;
use App\Models\Order;
use App\Services\OrderStatusService;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class PaymentWebhookService
{
    public function __construct(
        private MercadoPagoGateway $mercadoPago,
        private OrderStatusService $orderStatuses,
        private StockService $stock,
    ) {}

    public function handlePaymentId(string $paymentId): void
    {
        $payment = $this->mercadoPago->fetchPayment($paymentId);

        if ($payment->externalReference === null || $payment->externalReference === '') {
            return;
        }

        DB::transaction(function () use ($payment): void {
            /** @var Order|null $order */
            $order = Order::query()
                ->where('public_token', $payment->externalReference)
                ->lockForUpdate()
                ->first();

            if ($order === null) {
                return;
            }

            if ($order->mp_payment_id === $payment->id) {
                return;
            }

            if ($order->status === OrderStatus::Paid) {
                if ($order->mp_payment_id !== null && $order->mp_payment_id !== $payment->id) {
                    $order->forceFill(['needs_review' => true])->save();
                }

                return;
            }

            if ($order->status !== OrderStatus::PendingPayment) {
                return;
            }

            if ($payment->transactionAmount !== $order->total) {
                $order->forceFill(['needs_review' => true])->save();

                return;
            }

            if ($payment->status !== 'approved') {
                return;
            }

            $order->forceFill(['mp_payment_id' => $payment->id])->save();

            $stockOk = $this->stock->tryDecrementForOrder($order);

            if (! $stockOk) {
                $order->forceFill(['needs_review' => true])->save();
                $this->queueNeedsReviewMail($order);
            }

            $this->orderStatuses->transition($order, OrderStatus::Paid);
        });
    }

    private function queueNeedsReviewMail(Order $order): void
    {
        $alertEmail = (string) config('services.orders.alert_email');

        if ($alertEmail === '') {
            return;
        }

        $orderId = $order->id;

        DB::afterCommit(function () use ($alertEmail, $orderId): void {
            $fresh = Order::query()->find($orderId);

            if ($fresh === null) {
                return;
            }

            Mail::to($alertEmail)->queue(new OrderNeedsReview($fresh));
        });
    }
}
