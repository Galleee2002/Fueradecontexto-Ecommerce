<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderStatusTransition;
use App\Mail\OrderStatusChanged;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class OrderStatusService
{
    public function transition(Order $order, OrderStatus $to): Order
    {
        return DB::transaction(function () use ($order, $to) {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransitionTo($to)) {
                throw new InvalidOrderStatusTransition($locked->status, $to);
            }

            $locked->forceFill(['status' => $to])->save();

            $orderId = $locked->id;
            $statusValue = $to->value;

            DB::afterCommit(function () use ($orderId, $statusValue): void {
                $fresh = Order::query()->find($orderId);

                if ($fresh === null) {
                    return;
                }

                Mail::to($fresh->email)->queue(new OrderStatusChanged($fresh, OrderStatus::from($statusValue)));
            });

            return $locked->fresh();
        });
    }

    /**
     * Cancela pedidos pending_payment con más de 24 h.
     *
     * @return int cantidad cancelada
     */
    public function cancelUnpaidOlderThanHours(int $hours = 24): int
    {
        $cutoff = now()->subHours($hours);
        $cancelled = 0;

        Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->where('created_at', '<=', $cutoff)
            ->orderBy('id')
            ->each(function (Order $order) use (&$cancelled): void {
                $this->transition($order, OrderStatus::Cancelled);
                $cancelled++;
            });

        return $cancelled;
    }
}
