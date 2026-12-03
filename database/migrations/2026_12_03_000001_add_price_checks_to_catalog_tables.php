<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Precios y recargos no pueden ser negativos. Mismo criterio que
     * product_variants.stock: CHECK en pgsql, triggers en sqlite.
     */
    private const CHECKS = [
        ['product_types', 'base_price', 'product_types_base_price_non_negative'],
        ['print_sizes', 'surcharge', 'print_sizes_surcharge_non_negative'],
    ];

    public function up(): void
    {
        $driver = DB::getDriverName();

        foreach (self::CHECKS as [$table, $column, $name]) {
            if ($driver === 'pgsql') {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$column} >= 0)");
            } elseif ($driver === 'sqlite') {
                DB::unprepared("CREATE TRIGGER {$name}_insert BEFORE INSERT ON {$table} FOR EACH ROW WHEN NEW.{$column} < 0 BEGIN SELECT RAISE(ABORT, 'valor no puede ser negativo'); END");
                DB::unprepared("CREATE TRIGGER {$name}_update BEFORE UPDATE ON {$table} FOR EACH ROW WHEN NEW.{$column} < 0 BEGIN SELECT RAISE(ABORT, 'valor no puede ser negativo'); END");
            }
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        foreach (self::CHECKS as [$table, $column, $name]) {
            if ($driver === 'pgsql') {
                DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$name}");
            } elseif ($driver === 'sqlite') {
                DB::unprepared("DROP TRIGGER IF EXISTS {$name}_insert");
                DB::unprepared("DROP TRIGGER IF EXISTS {$name}_update");
            }
        }
    }
};
