<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class BranchAndWarehouseSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            [
                'name' => 'Dar es Salaam Main',
                'code' => 'DSM-001',
                'phone' => '+255 22 123 4567',
                'email' => 'dsm@motorcycle-erp.co.tz',
                'address' => 'Nyerere Road, Dar es Salaam',
                'warehouses' => [
                    ['name' => 'Main Store', 'code' => 'MS', 'type' => 'main_store'],
                    ['name' => 'Retail Shop', 'code' => 'RS', 'type' => 'retail_shop'],
                    ['name' => 'Workshop Store', 'code' => 'WS', 'type' => 'workshop_store'],
                ],
            ],
            [
                'name' => 'Arusha Branch',
                'code' => 'ARU-001',
                'phone' => '+255 27 123 4567',
                'email' => 'arusha@motorcycle-erp.co.tz',
                'address' => 'Sokoine Road, Arusha',
                'warehouses' => [
                    ['name' => 'Arusha Main Store', 'code' => 'MS', 'type' => 'main_store'],
                    ['name' => 'Arusha Workshop', 'code' => 'WS', 'type' => 'workshop_store'],
                ],
            ],
        ];

        foreach ($branches as $b) {
            $branch = Branch::firstOrCreate(
                ['code' => $b['code']],
                [
                    'name' => $b['name'],
                    'code' => $b['code'],
                    'phone' => $b['phone'],
                    'email' => $b['email'],
                    'address' => $b['address'],
                    'is_active' => true,
                ]
            );

            foreach ($b['warehouses'] as $w) {
                Warehouse::firstOrCreate(
                    ['branch_id' => $branch->id, 'code' => $w['code']],
                    [
                        'branch_id' => $branch->id,
                        'name' => $w['name'],
                        'code' => $w['code'],
                        'warehouse_type' => $w['type'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}