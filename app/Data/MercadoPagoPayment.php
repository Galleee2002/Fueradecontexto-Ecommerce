<?php

namespace App\Data;

readonly class MercadoPagoPayment
{
    public function __construct(
        public string $id,
        public string $status,
        public int $transactionAmount,
        public ?string $externalReference,
    ) {}
}
