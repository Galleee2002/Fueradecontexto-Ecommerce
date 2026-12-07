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
        // Tipos: [code, nombre, precio base, personalizable, varias estampas, talles]
        $tipos = [
            ['remera', 'Remera', 20000, true, true, self::TALLES],
            ['buzo_redondo', 'Buzo cuello redondo', 32000, true, true, self::TALLES],
            ['buzo_capucha', 'Buzo con capucha', 35000, true, true, self::TALLES],
            // PROVISORIO: el precio base de la gorra está sin definir.
            ['gorra', 'Gorra', 20000, true, false, ['Única']],
            ['cubrecalzado', 'Cubrecalzado', 20000, false, false, ['Única']],
        ];

        foreach ($tipos as [$code, $name, $price, $customizable, $multiple, $talles]) {
            $tipo = ProductType::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'base_price' => $price,
                    'customizable' => $customizable,
                    'allows_multiple_prints' => $multiple,
                ],
            );

            $producto = Product::firstOrCreate(
                ['product_type_id' => $tipo->id, 'name' => $name],
                ['active' => true],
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

        // Tamaños: [code, recargo, frente, dorso, manga, ancho cm, alto cm]
        // Mangas solo 10cm: provisorio hasta definir qué es "grande".
        $tamanios = [
            ['10cm', 3000, true, true, true, 10, 10],
            ['20x30', 6000, true, true, false, 20, 30],
            ['30x40', 9000, true, true, false, 30, 40],
            ['40x50', 12000, false, true, false, 40, 50],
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
