<?php

namespace App\Console\Commands;

use App\Services\OrderStatusService;
use Illuminate\Console\Command;

class CancelUnpaidOrders extends Command
{
    protected $signature = 'orders:cancel-unpaid';

    protected $description = 'Cancela pedidos pendientes de pago con más de 24 horas';

    public function handle(OrderStatusService $statuses): int
    {
        $cancelled = $statuses->cancelUnpaidOlderThanHours(24);

        $this->info("Cancelados: {$cancelled}.");

        return self::SUCCESS;
    }
}
