<?php

namespace App\Support;

use App\Enums\PrintZone;
use App\Models\PrintSize;
use App\Models\Setting;

class SharedCatalogData
{
    /**
     * @return list<array{code: string, side: string}>
     */
    public static function printZones(): array
    {
        return array_map(
            fn (PrintZone $zone) => [
                'code' => $zone->value,
                'side' => $zone->side(),
            ],
            PrintZone::cases(),
        );
    }

    /**
     * @return list<array{
     *     code: string,
     *     surcharge: int,
     *     widthCm: int,
     *     heightCm: int,
     *     minPx: array{0: int, 1: int},
     *     allowed: array{front: bool, back: bool, sleeve: bool}
     * }>
     */
    public static function printSizes(): array
    {
        $dpi = (int) config('configurador.min_dpi');

        return PrintSize::query()
            ->orderBy('id')
            ->get()
            ->map(fn (PrintSize $size) => [
                'code' => $size->code,
                'surcharge' => $size->surcharge,
                'widthCm' => $size->width_cm,
                'heightCm' => $size->height_cm,
                'minPx' => $size->minPixels($dpi),
                'allowed' => [
                    'front' => $size->allowed_front,
                    'back' => $size->allowed_back,
                    'sleeve' => $size->allowed_sleeve,
                ],
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public static function provinces(): array
    {
        return ProvinciasCorreo::options();
    }

    public static function shippingFreeFrom(): int
    {
        return Setting::integer('shipping_free_from');
    }
}
