<?php

namespace Tests\Feature;

use App\Models\DesignImage;
use App\Models\PrintSize;
use App\Models\ProductType;
use App\Models\ProductVariant;
use App\Services\PrintValidator;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\Validator;
use Tests\TestCase;

class PrintRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_remera_acepta_dos_estampas_en_zonas_distintas(): void
    {
        $validator = $this->validar('remera', [
            $this->estampa($this->imagenPara('10cm'), 'front_center', '10cm'),
            $this->estampa($this->imagenPara('10cm'), 'sleeve_left', '10cm'),
        ]);

        $this->assertTrue($validator->passes(), $validator->errors()->toJson());
    }

    public function test_rechaza_zona_desconocida_y_ausente(): void
    {
        $imagen = $this->imagenPara('10cm');

        $desconocida = $this->validar('remera', [
            $this->estampa($imagen, 'pecho', '10cm'),
        ]);
        $this->assertTrue($desconocida->fails());
        $this->assertTrue($desconocida->errors()->has('prints.0.zone'));

        $sinZona = $this->estampa($imagen, 'front_center', '10cm');
        unset($sinZona['zone']);
        $ausente = $this->validar('remera', [$sinZona]);
        $this->assertTrue($ausente->fails());
        $this->assertTrue($ausente->errors()->has('prints.0.zone'));
    }

    public function test_rechaza_zona_repetida(): void
    {
        $validator = $this->validar('remera', [
            $this->estampa($this->imagenPara('10cm'), 'front_center', '10cm'),
            $this->estampa($this->imagenPara('10cm'), 'front_center', '10cm'),
        ]);

        $this->assertTrue($validator->fails());
        $this->assertSame(
            'No se puede repetir la ubicación en la misma prenda.',
            $validator->errors()->first('prints.1.zone'),
        );
    }

    public function test_gorra_acepta_varias_estampas_en_zonas_distintas(): void
    {
        $dos = $this->validar('gorra_trucker', [
            $this->estampa($this->imagenPara('10cm'), 'front_center', '10cm'),
            $this->estampa($this->imagenPara('10cm'), 'back_center', '10cm'),
        ]);
        $this->assertTrue($dos->passes(), $dos->errors()->toJson());

        $gabardina = $this->validar('gorra_gabardina', [
            $this->estampa($this->imagenPara('10cm'), 'front_center', '10cm'),
        ]);
        $this->assertTrue($gabardina->passes(), $gabardina->errors()->toJson());
    }

    public function test_cubrecalzado_rechaza_cualquier_estampa(): void
    {
        $validator = $this->validar('cubrecalzado', [
            $this->estampa($this->imagenPara('10cm'), 'front_center', '10cm'),
        ]);

        $this->assertTrue($validator->fails());
        $this->assertSame('Esta prenda no se puede personalizar.', $validator->errors()->first('prints'));
    }

    public function test_tamanio_40x50_solo_en_dorso_y_30x40_entra_en_el_frente(): void
    {
        $frenteGrande = $this->validar('remera', [
            $this->estampa($this->imagenPara('40x50'), 'front_center', '40x50'),
        ]);
        $this->assertTrue($frenteGrande->fails());
        $this->assertSame(
            'Ese tamaño de estampa no está permitido en esa ubicación.',
            $frenteGrande->errors()->first('prints.0.print_size_code'),
        );

        $dorso = $this->validar('remera', [
            $this->estampa($this->imagenPara('40x50'), 'back_center', '40x50'),
        ]);
        $this->assertTrue($dorso->passes(), $dorso->errors()->toJson());

        $frente = $this->validar('remera', [
            $this->estampa($this->imagenPara('30x40'), 'front_left_chest', '30x40'),
        ]);
        $this->assertTrue($frente->passes(), $frente->errors()->toJson());
    }

    public function test_manga_acepta_10cm_y_35x10_y_rechaza_20x30(): void
    {
        $grande = $this->validar('buzo_redondo', [
            $this->estampa($this->imagenPara('20x30'), 'sleeve_right', '20x30'),
        ]);
        $this->assertTrue($grande->fails());
        $this->assertSame(
            'Ese tamaño de estampa no está permitido en esa ubicación.',
            $grande->errors()->first('prints.0.print_size_code'),
        );

        $chica = $this->validar('buzo_capucha', [
            $this->estampa($this->imagenPara('10cm'), 'sleeve_right', '10cm'),
        ]);
        $this->assertTrue($chica->passes(), $chica->errors()->toJson());

        $mangaLarga = $this->validar('remera', [
            $this->estampa($this->imagenPara('35x10'), 'sleeve_left', '35x10'),
        ]);
        $this->assertTrue($mangaLarga->passes(), $mangaLarga->errors()->toJson());

        $frente35 = $this->validar('remera', [
            $this->estampa($this->imagenPara('35x10'), 'front_center', '35x10'),
        ]);
        $this->assertTrue($frente35->fails());
        $this->assertSame(
            'Ese tamaño de estampa no está permitido en esa ubicación.',
            $frente35->errors()->first('prints.0.print_size_code'),
        );
    }

    public function test_placement_vacio_es_nulo_y_rechaza_largo_o_simbolos(): void
    {
        $vacio = $this->validar('remera', [
            $this->estampa($this->imagenPara('10cm'), placement: '   '),
        ]);
        $this->assertTrue($vacio->passes(), $vacio->errors()->toJson());
        $this->assertNull($vacio->validated()['prints'][0]['placement']);

        $largo = $this->validar('remera', [
            $this->estampa($this->imagenPara('10cm'), placement: str_repeat('a', 121)),
        ]);
        $this->assertTrue($largo->fails());
        $this->assertTrue($largo->errors()->has('prints.0.placement'));

        $conSimbolos = $this->validar('remera', [
            $this->estampa($this->imagenPara('10cm'), placement: 'arriba del <logo>'),
        ]);
        $this->assertTrue($conSimbolos->fails());
        $this->assertSame(
            'La descripción de la ubicación no puede incluir los símbolos < o >.',
            $conSimbolos->errors()->first('prints.0.placement'),
        );
    }

    public function test_rechaza_imagen_por_debajo_de_la_resolucion_minima(): void
    {
        [$ancho, $alto] = $this->minimos('10cm');
        $validator = $this->validar('remera', [
            $this->estampa($this->imagen($ancho - 1, $alto), 'front_center', '10cm'),
        ]);

        $this->assertTrue($validator->fails());
        $this->assertSame(
            "La imagen es muy chica para ese tamaño. Necesita al menos {$ancho}×{$alto} px.",
            $validator->errors()->first('prints.0.design_image_id'),
        );
    }

    public function test_acepta_imagen_en_orientacion_invertida(): void
    {
        [$ancho, $alto] = $this->minimos('20x30');
        $validator = $this->validar('remera', [
            $this->estampa($this->imagen($alto, $ancho), 'front_right_chest', '20x30'),
        ]);

        $this->assertTrue($validator->passes(), $validator->errors()->toJson());
    }

    public function test_rechaza_imagen_vencida(): void
    {
        $imagen = $this->imagenPara('10cm');
        $imagen->update(['expires_at' => now()->subMinute()]);

        $validator = $this->validar('remera', [
            $this->estampa($imagen, 'front_center', '10cm'),
        ]);

        $this->assertTrue($validator->fails());
        $this->assertSame(
            'La imagen no existe o venció. Subila de nuevo.',
            $validator->errors()->first('prints.0.design_image_id'),
        );
    }

    public function test_rechaza_imagen_ya_reclamada_por_un_pedido(): void
    {
        $imagen = $this->imagenPara('10cm');
        $imagen->update(['expires_at' => null]);

        $validator = $this->validar('remera', [
            $this->estampa($imagen, 'front_center', '10cm'),
        ]);

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('prints.0.design_image_id'));
    }

    public function test_validar_estampas_no_cambia_el_stock(): void
    {
        $antes = ProductVariant::query()->orderBy('id')->pluck('stock', 'id')->all();

        $validator = $this->validar('remera', [
            $this->estampa($this->imagenPara('10cm'), 'front_center', '10cm'),
            $this->estampa($this->imagenPara('30x40'), 'back_center', '30x40'),
        ]);
        $this->assertTrue($validator->passes(), $validator->errors()->toJson());

        $despues = ProductVariant::query()->orderBy('id')->pluck('stock', 'id')->all();
        $this->assertSame($antes, $despues);
    }

    /**
     * @param  array<int, array<string, mixed>>  $prints
     */
    private function validar(string $tipo, array $prints): Validator
    {
        return app(PrintValidator::class)->make(
            ProductType::where('code', $tipo)->firstOrFail(),
            $prints,
        );
    }

    private function imagenPara(string $code): DesignImage
    {
        [$ancho, $alto] = $this->minimos($code);

        return $this->imagen($ancho, $alto);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function minimos(string $code): array
    {
        return PrintSize::where('code', $code)->firstOrFail()->minPixels((int) config('configurador.min_dpi'));
    }

    private function imagen(int $ancho, int $alto): DesignImage
    {
        return DesignImage::create([
            'path' => 'design-images/'.fake()->uuid().'.png',
            'width_px' => $ancho,
            'height_px' => $alto,
            'expires_at' => now()->addHour(),
        ]);
    }

    /**
     * @return array{zone: string, print_size_code: string, design_image_id: string, placement: string|null}
     */
    private function estampa(DesignImage $imagen, string $zone = 'front_center', string $size = '10cm', ?string $placement = null): array
    {
        return [
            'zone' => $zone,
            'print_size_code' => $size,
            'design_image_id' => $imagen->id,
            'placement' => $placement,
        ];
    }
}
