<?php

namespace App\Jobs;

use App\Mail\StockBackInStock;
use App\Models\ProductVariant;
use App\Models\StockAlert;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class NotifyStockBackInStock implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public int $variantId,
    ) {}

    public function handle(): void
    {
        $variant = ProductVariant::query()->with('product')->find($this->variantId);

        if ($variant === null) {
            return;
        }

        $productName = $variant->product?->name ?? 'Producto';

        StockAlert::query()
            ->where('product_variant_id', $this->variantId)
            ->orderBy('id')
            ->each(function (StockAlert $alert) use ($variant, $productName): void {
                Mail::to($alert->email)->send(new StockBackInStock($variant, $productName));
                $alert->delete();
            });
    }
}
