<?php

namespace Database\Seeders;

use App\Models\TaxRate;
use Illuminate\Database\Seeder;

class TaxRateSeeder extends Seeder
{
    public function run(): void
    {
        $rates = [
            ['name' => 'VAT 18%', 'rate' => 18.0000, 'is_compound' => false],
            ['name' => 'Zero Rated', 'rate' => 0.0000, 'is_compound' => false],
            ['name' => 'Exempt', 'rate' => 0.0000, 'is_compound' => false],
        ];

        foreach ($rates as $r) {
            TaxRate::firstOrCreate(['name' => $r['name']], $r);
        }
    }
}