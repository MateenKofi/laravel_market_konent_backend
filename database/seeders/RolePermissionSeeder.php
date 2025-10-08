<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Clear cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'create',
            'edit',
            'delete',
            'view',
            'manage-users',
            'manage-providers',
            'manage-clients',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'api',
            ]);
        }

        // Roles
        $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'api']);
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'api']);
        $provider = Role::firstOrCreate(['name' => 'provider', 'guard_name' => 'api']);
        $staff = Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'api']);
        $client = Role::firstOrCreate(['name' => 'client', 'guard_name' => 'api']);

        // Assign permissions
        $superAdmin->syncPermissions(Permission::all());
        $admin->syncPermissions(Permission::all());
        $provider->syncPermissions(['view', 'edit', 'create']);
        $staff->syncPermissions(['view']);
        $client->syncPermissions(['view']);
    }
}
