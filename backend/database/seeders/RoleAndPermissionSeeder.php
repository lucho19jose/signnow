<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleAndPermissionSeeder extends Seeder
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
            'view documents',
            'create documents',
            'edit documents',
            'delete documents',
            'send documents',
            'sign documents',

            // Template permissions
            'view templates',
            'create templates',
            'edit templates',
            'delete templates',
            'share templates',

            // Team permissions
            'view teams',
            'create teams',
            'edit teams',
            'delete teams',
            'manage team members',

            // User permissions
            'view users',
            'create users',
            'edit users',
            'delete users',

            // Admin permissions
            'access admin panel',
            'manage roles',
            'manage permissions',
            'view audit logs',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Create roles and assign permissions

        // Super Admin role - has all permissions
        $superAdmin = Role::create(['name' => 'super_admin']);
        $superAdmin->givePermissionTo(Permission::all());

        // Admin role - can manage most things except system settings
        $admin = Role::create(['name' => 'admin']);
        $admin->givePermissionTo([
            'view documents',
            'create documents',
            'edit documents',
            'delete documents',
            'send documents',
            'view templates',
            'create templates',
            'edit templates',
            'delete templates',
            'share templates',
            'view teams',
            'edit teams',
            'manage team members',
            'view users',
            'edit users',
            'access admin panel',
            'view audit logs',
        ]);

        // Team Admin role - can manage team and its members
        $teamAdmin = Role::create(['name' => 'team_admin']);
        $teamAdmin->givePermissionTo([
            'view documents',
            'create documents',
            'edit documents',
            'delete documents',
            'send documents',
            'view templates',
            'create templates',
            'edit templates',
            'delete templates',
            'view teams',
            'edit teams',
            'manage team members',
        ]);

        // User role - basic user with document permissions
        $user = Role::create(['name' => 'user']);
        $user->givePermissionTo([
            'view documents',
            'create documents',
            'edit documents',
            'delete documents',
            'send documents',
            'sign documents',
            'view templates',
            'create templates',
            'edit templates',
            'delete templates',
        ]);

        // Signer role - can only view and sign documents (for external signers who create accounts)
        $signer = Role::create(['name' => 'signer']);
        $signer->givePermissionTo([
            'view documents',
            'sign documents',
        ]);

        $this->command->info('Roles and permissions created successfully!');
    }
}
