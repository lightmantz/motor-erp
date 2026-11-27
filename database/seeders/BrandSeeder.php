<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            'Bajaj', 'TVS', 'Honda', 'Yamaha', 'Hero', 'Haojue',
            'Bosch', 'NGK', 'Denso', 'Yuasa', 'Mobil', 'Castrol',
            'Total', 'Shell', 'MRF', 'CEAT', 'Generic', 'Boxer', 'Sinoray'
        ];

        foreach ($brands as $name) {
            Brand::firstOrCreate(['name' => $name], ['name' => $name, 'is_active' => true]);
        }
    }
}