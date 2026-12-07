<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('design_images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('path')->unique(); // clave del objeto en R2
            $table->unsignedInteger('width_px');
            $table->unsignedInteger('height_px');
            // Nulo cuando la imagen ya pertenece a un pedido (B6). Si vence, la limpia el job.
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('design_images');
    }
};
