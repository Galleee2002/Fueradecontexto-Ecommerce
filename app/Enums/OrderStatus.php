<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case InProduction = 'in_production';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'pendiente de pago',
            self::Paid => 'pago recibido',
            self::InProduction => 'en producción',
            self::Shipped => 'enviado',
            self::Delivered => 'entregado',
            self::Cancelled => 'cancelado',
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::PendingPayment => in_array($next, [self::Paid, self::Cancelled], true),
            self::Paid => $next === self::InProduction,
            self::InProduction => $next === self::Shipped,
            self::Shipped => $next === self::Delivered,
            self::Delivered, self::Cancelled => false,
        };
    }

    /**
     * Transiciones que el admin puede disparar desde el panel.
     * paid y cancelled los dispara el sistema (B6 / comando 24 h).
     *
     * @return list<self>
     */
    public function adminAllowedTransitions(): array
    {
        return match ($this) {
            self::Paid => [self::InProduction],
            self::InProduction => [self::Shipped],
            self::Shipped => [self::Delivered],
            self::PendingPayment, self::Delivered, self::Cancelled => [],
        };
    }
}
