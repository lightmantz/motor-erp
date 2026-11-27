<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $roles = ['super_admin', 'admin', 'manager', 'cashier', 'mechanic'];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        // Give super_admin all permissions once they exist
        $superAdmin = Role::where('name', 'super_admin')->first();
        if ($superAdmin && Permission::count() > 0) {
            $superAdmin->syncPermissions(Permission::all());
        }
    }
}