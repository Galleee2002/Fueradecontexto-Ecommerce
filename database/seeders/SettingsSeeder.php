<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        // Umbral de envío gratis. El valor vive acá, no en el código de negocio.
        Setting::updateOrCreate(
            ['key' => 'shipping_free_from'],
            ['value' => '50000'],
        );
    }
}
