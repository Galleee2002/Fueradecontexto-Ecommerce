<?php

namespace Tests\Feature;

use App\Exceptions\ShippingRequiresSpecialHandlingException;
use App\Services\Shipping\Packaging\ConservativePackaging;
use App\Services\Shipping\Packaging\PackagingStrategy;
use InvalidArgumentException;
use Tests\TestCase;

class PackagingTest extends TestCase
{
    private function item(int $weight, int $width, int $height, int $length, int $quantity = 1): array
    {
        return [
            'weight_grams' => $weight, 'width_cm' => $width, 'height_cm' => $height,
            'length_cm' => $length, 'quantity' => $quantity,
        ];
    }

    public function test_un_item_devuelve_sus_medidas(): void
    {
        $package = (new ConservativePackaging)->pack([$this->item(100, 20, 30, 4)]);

        $this->assertSame(['weight' => 100, 'height' => 30, 'width' => 20, 'length' => 4], $package);
    }

    public function test_dos_items_suman_peso_y_largo_y_toman_maximos(): void
    {
        $package = (new ConservativePackaging)->pack([
            $this->item(100, 20, 30, 4),
            $this->item(200, 25, 10, 6),
        ]);

        $this->assertSame(['weight' => 300, 'height' => 30, 'width' => 25, 'length' => 10], $package);
    }

    public function test_la_cantidad_multiplica_peso_y_largo(): void
    {
        $package = (new ConservativePackaging)->pack([$this->item(100, 20, 30, 4, 3)]);

        $this->assertSame(['weight' => 300, 'height' => 30, 'width' => 20, 'length' => 12], $package);
    }

    public function test_un_item_que_supera_el_maximo_lanza_excepcion(): void
    {
        $this->expectException(ShippingRequiresSpecialHandlingException::class);

        (new ConservativePackaging)->pack([$this->item(100, 151, 10, 4)]);
    }

    public function test_el_apilado_que_supera_el_maximo_lanza_excepcion(): void
    {
        $this->expectException(ShippingRequiresSpecialHandlingException::class);

        (new ConservativePackaging)->pack([$this->item(100, 20, 30, 10, 16)]);
    }

    public function test_exactamente_el_maximo_es_valido(): void
    {
        $package = (new ConservativePackaging)->pack([$this->item(100, 150, 10, 150)]);

        $this->assertSame(150, $package['width']);
        $this->assertSame(150, $package['length']);
    }

    public function test_peso_mayor_a_25000_gramos_lanza_excepcion_de_dominio(): void
    {
        $this->expectException(ShippingRequiresSpecialHandlingException::class);

        (new ConservativePackaging)->pack([$this->item(5001, 20, 30, 4, 5)]);
    }

    public function test_peso_exactamente_25000_gramos_es_valido(): void
    {
        $package = (new ConservativePackaging)->pack([$this->item(12500, 20, 30, 4, 2)]);

        $this->assertSame(25000, $package['weight']);
    }

    public function test_carrito_vacio_lanza_excepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ConservativePackaging)->pack([]);
    }

    public function test_la_estrategia_por_defecto_es_la_conservadora(): void
    {
        $this->assertInstanceOf(ConservativePackaging::class, app(PackagingStrategy::class));
    }
}
