<?php

namespace App\Contracts;

use App\Data\MercadoPagoPayment;
use App\Models\Order;

interface MercadoPagoGateway
{
    /**
     * Crea la preferencia de Checkout Pro y devuelve la URL de pago (init_point).
     */
    public function createPreference(Order $order): string;

    /**
     * Consulta un pago por id en la API de Mercado Pago.
     */
    public function fetchPayment(string $id): MercadoPagoPayment;
}
