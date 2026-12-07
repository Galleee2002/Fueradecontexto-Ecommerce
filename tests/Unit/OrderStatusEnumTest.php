<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OrderStatusEnumTest extends TestCase
{
    #[DataProvider('validTransitions')]
    public function test_transicion_valida(OrderStatus $from, OrderStatus $to): void
    {
        $this->assertTrue($from->canTransitionTo($to));
    }

    #[DataProvider('invalidTransitions')]
    public function test_transicion_invalida(OrderStatus $from, OrderStatus $to): void
    {
        $this->assertFalse($from->canTransitionTo($to));
    }

    /**
     * @return array<string, array{OrderStatus, OrderStatus}>
     */
    public static function validTransitions(): array
    {
        return [
            'pending_to_paid' => [OrderStatus::PendingPayment, OrderStatus::Paid],
            'pending_to_cancelled' => [OrderStatus::PendingPayment, OrderStatus::Cancelled],
            'paid_to_production' => [OrderStatus::Paid, OrderStatus::InProduction],
            'production_to_shipped' => [OrderStatus::InProduction, OrderStatus::Shipped],
            'shipped_to_delivered' => [OrderStatus::Shipped, OrderStatus::Delivered],
        ];
    }

    /**
     * @return array<string, array{OrderStatus, OrderStatus}>
     */
    public static function invalidTransitions(): array
    {
        return [
            'shipped_to_paid' => [OrderStatus::Shipped, OrderStatus::Paid],
            'paid_to_shipped' => [OrderStatus::Paid, OrderStatus::Shipped],
            'delivered_to_shipped' => [OrderStatus::Delivered, OrderStatus::Shipped],
            'cancelled_to_paid' => [OrderStatus::Cancelled, OrderStatus::Paid],
            'pending_to_shipped' => [OrderStatus::PendingPayment, OrderStatus::Shipped],
        ];
    }
}
