<?php

namespace Database\Seeders;

use App\Models\MotorcycleBrand;
use App\Models\MotorcycleModel;
use Illuminate\Database\Seeder;

class MotorcycleDataSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'Bajaj'  => [
                ['Boxer 100', 100, 2000, 2025],
                ['Boxer 150', 150, 2000, 2025],
                ['Pulsar 150', 150, 2005, 2025],
                ['Pulsar 180', 180, 2005, 2025],
                ['CT 100', 100, 2000, 2025],
            ],
            'TVS' => [
                ['HLX 100', 100, 2005, 2025],
                ['HLX 125', 125, 2005, 2025],
                ['HLX 150', 150, 2005, 2025],
                ['Apache 160', 160, 2010, 2025],
                ['Apache 180', 180, 2010, 2025],
                ['Star Sport', 100, 2005, 2025],
            ],
            'Honda' => [
                ['CG 125', 125, 2000, 2025],
                ['Ace 100', 100, 2000, 2025],
                ['CB 125', 125, 2010, 2025],
                ['Dream 100', 100, 2000, 2025],
                ['Wave 110', 110, 2005, 2025],
            ],
            'Yamaha' => [
                ['YBR 125', 125, 2005, 2025],
                ['Crux 100', 100, 2000, 2025],
                ['Crypton 110', 110, 2000, 2025],
                ['XTZ 125', 125, 2005, 2025],
            ],
            'Hero' => [
                ['CD 100', 100, 2005, 2025],
                ['Splendor', 100, 2005, 2025],
                ['Passion', 100, 2010, 2025],
            ],
            'Haojue' => [
                ['HJ 125', 125, 2010, 2025],
                ['HJ 150', 150, 2010, 2025],
                ['UD 110', 110, 2010, 2025],
            ],
        ];

        foreach ($data as $brandName => $models) {
            $brand = MotorcycleBrand::firstOrCreate(
                ['name' => $brandName],
                ['name' => $brandName, 'is_active' => true]
            );

            foreach ($models as [$modelName, $cc, $from, $to]) {
                MotorcycleModel::firstOrCreate(
                    ['motorcycle_brand_id' => $brand->id, 'model_name' => $modelName],
                    [
                        'engine_capacity_cc' => $cc,
                        'model_year_from' => $from,
                        'model_year_to' => $to,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}