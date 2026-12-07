<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductType;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function index(): Response
    {
        $types = ProductType::query()
            ->with(['products' => fn ($query) => $query->active()->orderBy('name')])
            ->orderBy('id')
            ->get()
            ->map(fn (ProductType $type) => [
                'code' => $type->code,
                'name' => $type->name,
                'fromPrice' => $type->base_price,
                'products' => $type->products->map(fn (Product $product) => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'description' => $product->description,
                ])->values()->all(),
            ])
            ->values()
            ->all();

        return Inertia::render('Catalog/Index', [
            'types' => $types,
        ]);
    }

    public function show(Product $product): Response
    {
        abort_unless($product->active, 404);

        $product->load(['productType', 'variants' => fn ($query) => $query
            ->orderBy('size')
            ->orderBy('color')]);

        $type = $product->productType;

        return Inertia::render('Catalog/Show', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'typeCode' => $type->code,
                'customizable' => $type->customizable,
                'allowsMultiplePrints' => $type->allows_multiple_prints,
                'widthCm' => $product->resolvedWidthCm(),
            ],
            'variants' => $product->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'size' => $variant->size,
                'color' => $variant->color,
                'stock' => $variant->stock,
            ])->values()->all(),
        ]);
    }
}
