<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\PrintSize;
use App\Models\ProductType;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/Settings/Edit', [
            'shippingFreeFrom' => Setting::integer('shipping_free_from'),
            'productTypes' => ProductType::query()
                ->orderBy('id')
                ->get()
                ->map(fn (ProductType $type) => [
                    'id' => $type->id,
                    'code' => $type->code,
                    'name' => $type->name,
                    'basePrice' => $type->base_price,
                ])
                ->values()
                ->all(),
            'printSizes' => PrintSize::query()
                ->orderBy('id')
                ->get()
                ->map(fn (PrintSize $size) => [
                    'id' => $size->id,
                    'code' => $size->code,
                    'surcharge' => $size->surcharge,
                ])
                ->values()
                ->all(),
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            Setting::query()->updateOrCreate(
                ['key' => 'shipping_free_from'],
                ['value' => (string) $data['shipping_free_from']],
            );

            foreach ($data['product_types'] as $row) {
                ProductType::query()
                    ->whereKey($row['id'])
                    ->update(['base_price' => $row['base_price']]);
            }

            foreach ($data['print_sizes'] as $row) {
                PrintSize::query()
                    ->whereKey($row['id'])
                    ->update(['surcharge' => $row['surcharge']]);
            }
        });

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Ajustes guardados.');
    }
}
