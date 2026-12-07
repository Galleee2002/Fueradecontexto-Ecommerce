<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_types', function (Blueprint $table) {
            // Si no es null, el precio con estampa usa este recargo fijo (una vez) en lugar de sumar print_sizes.surcharge.
            $table->unsignedInteger('print_flat_surcharge')->nullable()->after('allows_multiple_prints');
        });
    }

    public function down(): void
    {
        Schema::table('product_types', function (Blueprint $table) {
            $table->dropColumn('print_flat_surcharge');
        });
    }
};
