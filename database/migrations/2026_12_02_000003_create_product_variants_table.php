<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('size');
            $table->string('color');
            $table->integer('stock')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'size', 'color']);
        });

        // Laravel no tiene método fluido para CHECK: se aplica por driver.
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE product_variants ADD CONSTRAINT product_variants_stock_non_negative CHECK (stock >= 0)');
        } elseif ($driver === 'sqlite') {
            // SQLite no admite ADD CONSTRAINT: se emula con triggers.
            DB::unprepared("CREATE TRIGGER product_variants_stock_check_insert BEFORE INSERT ON product_variants FOR EACH ROW WHEN NEW.stock < 0 BEGIN SELECT RAISE(ABORT, 'stock no puede ser negativo'); END");
            DB::unprepared("CREATE TRIGGER product_variants_stock_check_update BEFORE UPDATE ON product_variants FOR EACH ROW WHEN NEW.stock < 0 BEGIN SELECT RAISE(ABORT, 'stock no puede ser negativo'); END");
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE product_variants DROP CONSTRAINT IF EXISTS product_variants_stock_non_negative');
        } elseif ($driver === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS product_variants_stock_check_insert');
            DB::unprepared('DROP TRIGGER IF EXISTS product_variants_stock_check_update');
        }

        Schema::dropIfExists('product_variants');
    }
};
