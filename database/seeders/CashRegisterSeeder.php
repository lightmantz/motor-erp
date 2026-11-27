<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\CashRegister;
use Illuminate\Database\Seeder;

class CashRegisterSeeder extends Seeder
{
    public function run(): void
    {
        $branches = Branch::all();
        foreach ($branches as $branch) {
            CashRegister::firstOrCreate(
                ['branch_id' => $branch->id, 'code' => 'CR-01'],
                ['branch_id' => $branch->id, 'name' => $branch->name . ' Main Register', 'code' => 'CR-01', 'is_active' => true]
            );
        }
    }
}