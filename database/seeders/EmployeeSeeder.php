<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Employee;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::where('code', 'DSM-001')->first();
        if (!$branch) return;

        $employees = [
            ['EMP-001', 'Juma', 'Mwangi', 'Manager', false],
            ['EMP-002', 'Asha', 'Hassan', 'Cashier', false],
            ['EMP-003', 'Peter', 'Kimaro', 'Mechanic', true],
            ['EMP-004', 'Salim', 'Ali', 'Mechanic', true],
            ['EMP-005', 'Grace', 'Mushi', 'Storekeeper', false],
        ];

        foreach ($employees as [$code, $first, $last, $position, $isMechanic]) {
            Employee::firstOrCreate(
                ['employee_code' => $code],
                [
                    'branch_id' => $branch->id,
                    'employee_code' => $code,
                    'first_name' => $first,
                    'last_name' => $last,
                    'position' => $position,
                    'hire_date' => now()->subMonths(rand(6, 36)),
                    'base_salary' => rand(300000, 1500000),
                    'is_mechanic' => $isMechanic,
                    'is_active' => true,
                ]
            );
        }
    }
}