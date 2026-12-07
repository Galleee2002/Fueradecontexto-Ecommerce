<?php

namespace App\Services;

use App\Events\VariantBackInStock;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function set(ProductVariant $variant, int $stock): void
    {
        DB::transaction(function () use ($variant, $stock): void {
            $previous = $variant->stock;
            $variant->update(['stock' => $stock]);

            if ($previous === 0 && $stock > 0) {
                $variantId = $variant->id;
                DB::afterCommit(fn () => VariantBackInStock::dispatch($variantId));
            }
        });
    }
}
