<?php

namespace App\Listeners;

use App\Events\VariantBackInStock;
use App\Jobs\NotifyStockBackInStock;

class QueueStockBackInStockNotification
{
    public function handle(VariantBackInStock $event): void
    {
        NotifyStockBackInStock::dispatch($event->variantId);
    }
}
