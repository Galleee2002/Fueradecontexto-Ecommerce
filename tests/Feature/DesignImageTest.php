<?php

namespace Tests\Feature;

use App\Models\DesignImage;
use App\Models\ProductType;
use App\Services\PrintValidator;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DesignImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        Storage::fake('s3');
    }

    public function test_png_con_alfa_se_guarda(): void
    {
        $response = $this->postJson(route('design-images.store'), [
            'file' => $this->archivoPng(600, 600, true),
        ]);

        $response->assertCreated();
        $imagen = DesignImage::firstOrFail();

        $response->assertExactJson([
            'id' => $imagen->id,
            'url' => $imagen->url(),
            'width_px' => 600,
            'height_px' => 600,
        ]);

        $this->assertSame("design-images/{$imagen->id}.png", $imagen->path);
        $this->assertEqualsWithDelta(now()->addHours(24)->timestamp, $imagen->expires_at->timestamp, 5);
        Storage::disk('s3')->assertExists($imagen->path);
    }

    public function test_rechaza_png_sin_alfa_y_jpg(): void
    {
        $sinAlfa = $this->postJson(route('design-images.store'), [
            'file' => $this->archivoPng(600, 600, false),
        ]);
        $sinAlfa->assertUnprocessable();
        $sinAlfa->assertJsonValidationErrors(['file']);
        $this->assertSame(
            'La imagen debe ser un PNG con fondo transparente.',
            $sinAlfa->json('errors.file.0'),
        );

        $jpg = $this->postJson(route('design-images.store'), [
            'file' => $this->archivoJpg(),
        ]);
        $jpg->assertUnprocessable();
        $jpg->assertJsonValidationErrors(['file']);
        $this->assertSame('La imagen debe ser un PNG.', $jpg->json('errors.file.0'));

        $this->assertSame(0, DesignImage::count());
        $this->assertSame([], Storage::disk('s3')->allFiles());
    }

    public function test_png_chico_se_guarda_pero_no_alcanza_para_el_tamanio(): void
    {
        $response = $this->postJson(route('design-images.store'), [
            'file' => $this->archivoPng(100, 100, true),
        ]);

        $response->assertCreated();
        $imagen = DesignImage::firstOrFail();
        $this->assertSame(100, $imagen->width_px);
        $this->assertSame(100, $imagen->height_px);

        $validator = app(PrintValidator::class)->make(
            ProductType::where('code', 'remera')->firstOrFail(),
            [[
                'zone' => 'front_center',
                'print_size_code' => '10cm',
                'design_image_id' => $imagen->id,
            ]],
        );

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('prints.0.design_image_id'));
    }

    public function test_prune_borra_solo_imagenes_vencidas(): void
    {
        $vencida = $this->registro('design-images/vencida.png', now()->subHour());
        $vigente = $this->registro('design-images/vigente.png', now()->addHour());
        $enPedido = $this->registro('design-images/pedido.png', null);

        $this->artisan('design-images:prune')->assertSuccessful();

        $this->assertDatabaseMissing('design_images', ['id' => $vencida->id]);
        Storage::disk('s3')->assertMissing($vencida->path);

        $this->assertDatabaseHas('design_images', ['id' => $vigente->id]);
        $this->assertDatabaseHas('design_images', ['id' => $enPedido->id]);
        Storage::disk('s3')->assertExists($vigente->path);
        Storage::disk('s3')->assertExists($enPedido->path);
    }

    private function registro(string $path, mixed $expiresAt): DesignImage
    {
        Storage::disk('s3')->put($path, 'png');

        return DesignImage::create([
            'path' => $path,
            'width_px' => 600,
            'height_px' => 600,
            'expires_at' => $expiresAt,
        ]);
    }

    private function archivoPng(int $ancho, int $alto, bool $conAlfa): UploadedFile
    {
        $imagen = imagecreatetruecolor($ancho, $alto);
        if ($imagen === false) {
            $this->fail('GD no pudo crear la imagen de prueba.');
        }

        if ($conAlfa) {
            imagealphablending($imagen, false);
            imagesavealpha($imagen, true);
            $transparente = imagecolorallocatealpha($imagen, 0, 0, 0, 127);
            imagefill($imagen, 0, 0, $transparente);
        } else {
            $rojo = imagecolorallocate($imagen, 255, 0, 0);
            imagefill($imagen, 0, 0, $rojo);
        }

        $ruta = tempnam(sys_get_temp_dir(), 'fdc');
        if ($ruta === false || ! imagepng($imagen, $ruta)) {
            imagedestroy($imagen);
            $this->fail('GD no pudo escribir el PNG de prueba.');
        }
        imagedestroy($imagen);

        return new UploadedFile($ruta, 'estampa.png', 'image/png', UPLOAD_ERR_OK, true);
    }

    private function archivoJpg(): UploadedFile
    {
        $imagen = imagecreatetruecolor(50, 50);
        if ($imagen === false) {
            $this->fail('GD no pudo crear la imagen de prueba.');
        }

        $ruta = tempnam(sys_get_temp_dir(), 'fdc');
        if ($ruta === false || ! imagejpeg($imagen, $ruta)) {
            imagedestroy($imagen);
            $this->fail('GD no pudo escribir el JPG de prueba.');
        }
        imagedestroy($imagen);

        return new UploadedFile($ruta, 'estampa.jpg', 'image/jpeg', UPLOAD_ERR_OK, true);
    }
}
