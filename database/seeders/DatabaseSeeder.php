<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            BranchAndWarehouseSeeder::class,
            TaxRateSeeder::class,
            UnitSeeder::class,
            CategorySeeder::class,
            BrandSeeder::class,
            MotorcycleDataSeeder::class,
            EmployeeSeeder::class,
            RoleSeeder::class,
            AdminUserSeeder::class,
            StockSeeder::class,
            CashRegisterSeeder::class,
        ]);
    }
}