<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Super Admin User (preserve existing accounts & passwords)
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@system.com'],
            [
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'password' => Hash::make('password'),
                'user_type' => User::TYPE_ADMIN,
                'email_verified_at' => now(),
            ]
        );

        // Assign super-admin role
        $superAdmin->assignRole('super-admin');

        // Create additional admin user
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'first_name' => 'Admin',
                'last_name' => 'User',
                'password' => Hash::make('password'),
                'user_type' => User::TYPE_ADMIN,
                'email_verified_at' => now(),
            ]
        );

        // Assign admin role
        $admin->assignRole('admin');

        // Create manager user
        $manager = User::firstOrCreate(
            ['email' => 'manager@example.com'],
            [
                'first_name' => 'Manager',
                'last_name' => 'User',
                'password' => Hash::make('password'),
                'user_type' => User::TYPE_ADMIN,
                'email_verified_at' => now(),
            ]
        );

        // Assign manager role
        $manager->assignRole('manager');

        $agent = User::firstOrCreate(
            ['email' => 'company@example.com'],
            [
                'first_name' => 'Company',
                'last_name' => 'User',
                'password' => Hash::make('password'),
                'user_type' => User::TYPE_AGENT,
                'email_verified_at' => now(),
            ]
        );

        // Assign agent role
        $agent->assignRole('agent');


        $customer = User::firstOrCreate(
            ['email' => 'customer@example.com'],
            [
                'first_name' => 'Customer',
                'last_name' => 'User',
                'password' => Hash::make('password'),
                'user_type' => User::TYPE_CUSTOMER,
                'email_verified_at' => now(),
            ]
        );

        // Assign customer role
        $customer->assignRole('customer');

    }
}
