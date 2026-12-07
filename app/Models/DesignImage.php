<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class DesignImage extends Model
{
    use HasUuids;

    protected $fillable = ['path', 'width_px', 'height_px', 'expires_at'];

    protected function casts(): array
    {
        return [
            'width_px' => 'integer',
            'height_px' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Imágenes vencidas. Las que tienen expires_at nulo (ya en un pedido) nunca entran.
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereNotNull('expires_at')->where('expires_at', '<=', now());
    }

    public function url(): string
    {
        return Storage::disk('s3')->url($this->path);
    }
}
