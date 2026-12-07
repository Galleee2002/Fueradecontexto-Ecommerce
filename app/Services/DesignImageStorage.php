<?php

namespace App\Services;

use App\Models\DesignImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DesignImageStorage
{
    public function __construct(private readonly PngInspector $inspector) {}

    /**
     * Valida el PNG, registra la fila y lo sube a R2.
     * Primero la fila y después el objeto: si la subida falla se borra la fila y no quedan huérfanos en R2.
     */
    public function store(UploadedFile $file): DesignImage
    {
        $dims = $this->inspector->inspect($file->getRealPath());

        $id = (string) Str::uuid();
        $path = "design-images/{$id}.png";

        // id no es asignable en masa: si no se setea aparte, HasUuids genera otro y el archivo no coincide con la fila.
        $image = new DesignImage([
            'path' => $path,
            'width_px' => $dims['width'],
            'height_px' => $dims['height'],
            'expires_at' => now()->addHours((int) config('configurador.image_ttl_hours')),
        ]);
        $image->id = $id;
        $image->save();

        try {
            // Sin 'visibility': el bucket es público y R2 no usa ACL.
            $subido = Storage::disk('s3')->putFileAs('design-images', $file, "{$id}.png", [
                'ContentType' => 'image/png',
            ]);

            // El disco tiene throw=false: false indica fallo.
            if ($subido === false) {
                throw new RuntimeException('No se pudo subir la imagen a R2.');
            }
        } catch (Throwable $e) {
            $image->delete();
            throw $e;
        }

        return $image;
    }

    /**
     * Borra imágenes vencidas y sin pedido, tanto en R2 como en la base.
     *
     * @return array{deleted: int, failed: int}
     */
    public function pruneExpired(): array
    {
        $deleted = 0;
        $failed = 0;

        DesignImage::expired()->chunkById(100, function ($images) use (&$deleted, &$failed) {
            foreach ($images as $candidate) {
                try {
                    $borrada = DB::transaction(function () use ($candidate) {
                        // Se re-verifica bajo lock: el checkout pudo asociarla a un pedido (expires_at = null) en el medio.
                        $image = DesignImage::expired()->whereKey($candidate->getKey())->lockForUpdate()->first();
                        if ($image === null) {
                            return false;
                        }

                        $disk = Storage::disk('s3');
                        // delete() devuelve true aunque el objeto no exista; false solo ante error real.
                        if ($disk->delete($image->path) === false) {
                            throw new RuntimeException("No se pudo borrar {$image->path} de R2.");
                        }

                        $image->delete();

                        return true;
                    });

                    if ($borrada) {
                        $deleted++;
                    }
                } catch (Throwable $e) {
                    $failed++;
                    Log::warning('No se pudo limpiar la imagen de diseño vencida.', [
                        'design_image_id' => $candidate->getKey(),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });

        return ['deleted' => $deleted, 'failed' => $failed];
    }
}
