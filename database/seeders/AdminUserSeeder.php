<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::where('code', 'DSM-001')->first();

        $admin = User::firstOrCreate(
            ['email' => 'admin@motorcycle-erp.co.tz'],
            [
                'name' => 'System Administrator',
                'email' => 'admin@motorcycle-erp.co.tz',
                'password' => Hash::make('password'),
                'branch_id' => $branch?->id,
                'phone' => '+255 700 000 000',
                'is_active' => true,
            ]
        );

        $role = Role::where('name', 'super_admin')->first();
        if ($role && !$admin->hasRole($role)) {
            $admin->assignRole($role);
        }
    }
}