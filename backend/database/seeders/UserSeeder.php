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
        // Create admin user
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@signnow.com',
            'password' => Hash::make('password'),
            'company' => 'SignNow',
            'job_title' => 'System Administrator',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $admin->assignRole('admin');

        // Create test user
        $user = User::create([
            'name' => 'Test User',
            'email' => 'user@signnow.com',
            'password' => Hash::make('password'),
            'company' => 'Test Company',
            'job_title' => 'Manager',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $user->assignRole('user');

        // Create business user
        $business = User::create([
            'name' => 'Business User',
            'email' => 'business@signnow.com',
            'password' => Hash::make('password'),
            'company' => 'Business Corp',
            'job_title' => 'Director',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $business->assignRole('business');

        // Create additional test users
        User::factory(10)->create()->each(function ($user) {
            $user->assignRole('user');
        });
    }
}
