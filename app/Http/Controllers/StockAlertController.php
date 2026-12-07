<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockAlertRequest;
use App\Models\StockAlert;
use Illuminate\Http\JsonResponse;

class StockAlertController extends Controller
{
    public function store(StoreStockAlertRequest $request): JsonResponse
    {
        $data = $request->validated();

        StockAlert::query()->firstOrCreate([
            'email' => strtolower($data['email']),
            'product_variant_id' => $data['product_variant_id'],
        ]);

        return response()->json([
            'message' => 'Te avisamos cuando vuelva el stock.',
        ], 201);
    }
}
