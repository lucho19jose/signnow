<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // Document permissions
            'create documents',
            'view documents',
            'edit documents',
            'delete documents',
            'send documents',
            'void documents',

            // Template permissions
            'create templates',
            'view templates',
            'edit templates',
            'delete templates',
            'publish templates',

            // User permissions
            'manage users',
            'view users',

            // Team permissions
            'create teams',
            'manage teams',
            'view team analytics',

            // Admin permissions
            'access admin panel',
            'view system logs',
            'manage settings',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Create roles and assign permissions

        // Admin role - full access
        $adminRole = Role::create(['name' => 'admin']);
        $adminRole->givePermissionTo(Permission::all());

        // User role - basic document access
        $userRole = Role::create(['name' => 'user']);
        $userRole->givePermissionTo([
            'create documents',
            'view documents',
            'edit documents',
            'delete documents',
            'send documents',
            'void documents',
            'create templates',
            'view templates',
            'edit templates',
            'delete templates',
        ]);

        // Business role - includes team management
        $businessRole = Role::create(['name' => 'business']);
        $businessRole->givePermissionTo([
            'create documents',
            'view documents',
            'edit documents',
            'delete documents',
            'send documents',
            'void documents',
            'create templates',
            'view templates',
            'edit templates',
            'delete templates',
            'publish templates',
            'create teams',
            'manage teams',
            'view team analytics',
        ]);

        // Guest role - view only
        $guestRole = Role::create(['name' => 'guest']);
        $guestRole->givePermissionTo([
            'view documents',
            'view templates',
        ]);
    }
}
