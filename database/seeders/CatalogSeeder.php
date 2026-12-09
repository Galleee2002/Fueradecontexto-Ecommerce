<?php

namespace Database\Seeders;

use App\Models\PrintSize;
use App\Models\Product;
use App\Models\ProductType;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    private const TALLES = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL'];

    // Colores provisorios hasta que se definan los reales.
    private const COLORES = ['Negro', 'Blanco'];

    private const STOCK_INICIAL = 5;

    public function run(): void
    {
        // Migrar el tipo legacy `gorra` al trucker (precios y código nuevos).
        ProductType::where('code', 'gorra')->update([
            'code' => 'gorra_trucker',
            'name' => 'Gorra trucker',
        ]);

        Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'gorra_trucker'))
            ->where('name', 'Gorra')
            ->update(['name' => 'Gorra trucker']);

        // PENDIENTE (la dueña): `length_cm` (grosor plegado) de todas las prendas y peso/medidas del
        // cubrecalzado van en null. Hay que completarlos (admin de productos) antes de habilitar
        // envíos con SHIPPING_DRIVER=micorreo; sin esos datos la cotización falla a propósito.
        // Tipos: code, nombre, base, personalizable, varias estampas, talles, peso g, ancho cm, alto cm, recargo fijo estampa|null
        $tipos = [
            ['remera', 'Remera', 20000, true, true, self::TALLES, 30, 15, 20, null],
            ['buzo_redondo', 'Buzo cuello redondo', 32000, true, true, self::TALLES, 90, 30, 20, null],
            ['buzo_capucha', 'Buzo con capucha', 35000, true, true, self::TALLES, 90, 30, 20, null],
            ['gorra_trucker', 'Gorra trucker', 8000, true, true, ['Única'], 15, 10, 10, 7000],
            ['gorra_gabardina', 'Gorra gabardina', 17000, true, true, ['Única'], 15, 10, 10, 4000],
            ['cubrecalzado', 'Cubrecalzado', 20000, false, false, ['Única'], null, null, null, null],
        ];

        foreach ($tipos as [$code, $name, $price, $customizable, $multiple, $talles, $weight, $width, $height, $flat]) {
            $tipo = ProductType::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'base_price' => $price,
                    'customizable' => $customizable,
                    'allows_multiple_prints' => $multiple,
                    'print_flat_surcharge' => $flat,
                ],
            );

            $producto = Product::updateOrCreate(
                ['product_type_id' => $tipo->id, 'name' => $name],
                [
                    'active' => true,
                    'weight_grams' => $weight,
                    'width_cm' => $width,
                    'height_cm' => $height,
                ],
            );

            foreach ($talles as $talle) {
                foreach (self::COLORES as $color) {
                    $producto->variants()->firstOrCreate(
                        ['size' => $talle, 'color' => $color],
                        ['stock' => self::STOCK_INICIAL],
                    );
                }
            }
        }

        // Tamaños: code, recargo, frente, dorso, manga, ancho cm, alto cm
        $tamanios = [
            ['10cm', 3000, true, true, true, 10, 10],
            ['20x30', 6000, true, true, false, 20, 30],
            ['30x40', 9000, true, true, false, 30, 40],
            ['40x50', 12000, false, true, false, 40, 50],
            ['35x10', 3000, false, false, true, 10, 35],
        ];

        foreach ($tamanios as [$code, $surcharge, $front, $back, $sleeve, $widthCm, $heightCm]) {
            PrintSize::updateOrCreate(
                ['code' => $code],
                [
                    'surcharge' => $surcharge,
                    'allowed_front' => $front,
                    'allowed_back' => $back,
                    'allowed_sleeve' => $sleeve,
                    'width_cm' => $widthCm,
                    'height_cm' => $heightCm,
                ],
            );
        }
    }
}
