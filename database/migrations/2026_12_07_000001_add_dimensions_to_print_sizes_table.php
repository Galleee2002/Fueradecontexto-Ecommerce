<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('print_sizes', function (Blueprint $table) {
            // Medidas en cm. Nullable: no se usa ->change() a NOT NULL (en sqlite reconstruye la tabla y pierde triggers).
            $table->unsignedSmallInteger('width_cm')->nullable();
            $table->unsignedSmallInteger('height_cm')->nullable();
        });

        // Completa las filas ya existentes según su código.
        $medidas = [
            '10cm' => [10, 10],
            '20x30' => [20, 30],
            '30x40' => [30, 40],
            '40x50' => [40, 50],
        ];

        foreach ($medidas as $code => [$ancho, $alto]) {
            DB::table('print_sizes')
                ->where('code', $code)
                ->update(['width_cm' => $ancho, 'height_cm' => $alto]);
        }
    }

    public function down(): void
    {
        Schema::table('print_sizes', function (Blueprint $table) {
            $table->dropColumn(['width_cm', 'height_cm']);
        });
    }
};
