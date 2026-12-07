<?php

namespace App\Console\Commands;

use App\Services\DesignImageStorage;
use Illuminate\Console\Command;

class PruneDesignImages extends Command
{
    protected $signature = 'design-images:prune';

    protected $description = 'Borra las imágenes de diseño vencidas y sin pedido (R2 y base de datos)';

    public function handle(DesignImageStorage $storage): int
    {
        $result = $storage->pruneExpired();

        $this->info("Borradas: {$result['deleted']}. Fallidas: {$result['failed']}.");

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
