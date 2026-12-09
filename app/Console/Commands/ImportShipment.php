<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Shipping\ShipmentImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportShipment extends Command
{
    protected $signature = 'shipping:import {order : ID o public_token del pedido}';

    protected $description = 'Importa un pedido como envío en Correo Argentino (MiCorreo)';

    public function handle(ShipmentImporter $importer): int
    {
        if (! config('services.micorreo.import_enabled')) {
            $this->error('La importación de envíos está desactivada (MICORREO_IMPORT_ENABLED).');

            return self::FAILURE;
        }

        $key = (string) $this->argument('order');
        $order = Order::query()
            ->where('public_token', $key)
            ->when(ctype_digit($key), fn ($query) => $query->orWhere('id', (int) $key))
            ->first();

        if ($order === null) {
            $this->error('No existe ese pedido.');

            return self::FAILURE;
        }

        if (in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::Cancelled], true)) {
            $this->error('Solo se pueden importar pedidos con el pago recibido.');

            return self::FAILURE;
        }

        try {
            $result = $importer->import($order);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Envío importado.');
        $this->line((string) json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }
}
