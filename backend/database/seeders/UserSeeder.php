<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create super admin user
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@signnow.com',
            'password' => Hash::make('Admin@123456'),
            'email_verified_at' => now(),
            'timezone' => 'UTC',
            'language' => 'en',
        ]);
        $superAdmin->assignRole('super_admin');

        // Create demo user
        $demoUser = User::create([
            'name' => 'Demo User',
            'email' => 'demo@signnow.com',
            'password' => Hash::make('Demo@123456'),
            'email_verified_at' => now(),
            'company' => 'SignNow Demo',
            'job_title' => 'Product Manager',
            'timezone' => 'UTC',
            'language' => 'en',
        ]);
        $demoUser->assignRole('user');

        $this->command->info('Users created successfully!');
        $this->command->info('Super Admin: admin@signnow.com / Admin@123456');
        $this->command->info('Demo User: demo@signnow.com / Demo@123456');
    }
}
