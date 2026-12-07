<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class PngInspector
{
    private const PNG_SIGNATURE = "\x89PNG\r\n\x1a\n";

    // Tipos de color del encabezado PNG.
    private const COLOR_GRAY_ALPHA = 4;

    private const COLOR_RGB_ALPHA = 6;

    private const COLOR_PALETTE = 3;

    /**
     * Verifica que el archivo sea un PNG real, decodificable y con canal alfa.
     *
     * @return array{width: int, height: int}
     *
     * @throws ValidationException
     */
    public function inspect(string $absolutePath): array
    {
        $colorType = $this->readColorType($absolutePath);

        // getimagesize antes de decodificar: evita agotar memoria con imágenes enormes.
        $info = @getimagesize($absolutePath);
        if ($info === false || $info[2] !== IMAGETYPE_PNG) {
            $this->fail('El archivo no es un PNG válido.');
        }

        [$width, $height] = $info;
        $maxSide = (int) config('configurador.max_side_px');
        $maxPixels = (int) config('configurador.max_pixels');

        if ($width < 1 || $height < 1 || $width > $maxSide || $height > $maxSide || $width * $height > $maxPixels) {
            $this->fail('La imagen es demasiado grande. Máximo '.$maxSide.' px por lado y '.number_format($maxPixels / 1000000, 0).' megapíxeles en total.');
        }

        if ($colorType === self::COLOR_PALETTE) {
            $image = $this->decode($absolutePath);
            $tieneAlfa = $this->paletteHasAlpha($image);
            imagedestroy($image);

            if (! $tieneAlfa) {
                $this->fail('La imagen debe ser un PNG con fondo transparente.');
            }
        } elseif ($colorType === self::COLOR_GRAY_ALPHA || $colorType === self::COLOR_RGB_ALPHA) {
            // Se decodifica igual para detectar archivos truncados o corruptos.
            imagedestroy($this->decode($absolutePath));
        } else {
            $this->fail('La imagen debe ser un PNG con fondo transparente.');
        }

        return ['width' => $width, 'height' => $height];
    }

    /**
     * Lee la firma PNG y el tipo de color (byte en el offset 25 del encabezado).
     */
    private function readColorType(string $path): int
    {
        $handle = @fopen($path, 'rb');
        $header = $handle ? fread($handle, 26) : false;
        if ($handle) {
            fclose($handle);
        }

        if ($header === false || strlen($header) < 26 || ! str_starts_with($header, self::PNG_SIGNATURE)) {
            $this->fail('El archivo no es un PNG válido.');
        }

        return ord($header[25]);
    }

    private function decode(string $path): \GdImage
    {
        // Laravel convierte warnings en excepciones: se captura el aviso de GD con un handler temporal.
        set_error_handler(static fn () => true);
        try {
            $image = imagecreatefrompng($path);
        } finally {
            restore_error_handler();
        }

        if ($image === false) {
            $this->fail('El archivo PNG está dañado o no se puede leer.');
        }

        return $image;
    }

    /**
     * En PNG de paleta, el alfa viene de tRNS: alguna entrada debe tener alfa > 0 en GD (0 = opaco, 127 = transparente).
     */
    private function paletteHasAlpha(\GdImage $image): bool
    {
        if (imageistruecolor($image)) {
            return false;
        }

        $total = imagecolorstotal($image);
        for ($i = 0; $i < $total; $i++) {
            if (imagecolorsforindex($image, $i)['alpha'] > 0) {
                return true;
            }
        }

        return false;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => [$message]]);
    }
}
