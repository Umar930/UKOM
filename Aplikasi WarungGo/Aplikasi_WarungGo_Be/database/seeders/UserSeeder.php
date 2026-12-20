<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Store;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Owner
        $owner = User::firstOrCreate(
            ['email' => 'owner@warunggo.com'],
            [
                'name' => 'Owner WarungGo',
                'password' => Hash::make('password123'),
                'role' => 'owner',
                'phone' => '081234567890',
            ]
        );

        // Create Store for Owner
        Store::firstOrCreate(
            ['user_id' => $owner->id],
            [
                'store_name' => 'WarungGo Pusat',
                'address' => 'Jl. Raya Utama No. 1, Jakarta',
                'phone' => '021-1234567',
            ]
        );

        // Create Admin
        User::firstOrCreate(
            ['email' => 'admin@warunggo.com'],
            [
                'name' => 'Admin WarungGo',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'phone' => '081234567891',
            ]
        );

        // Create Kasir
        User::firstOrCreate(
            ['email' => 'kasir@warunggo.com'],
            [
                'name' => 'Kasir WarungGo',
                'password' => Hash::make('password123'),
                'role' => 'kasir',
                'phone' => '081234567892',
            ]
        );

        // Create additional Kasir for testing
        User::firstOrCreate(
            ['email' => 'kasir2@warunggo.com'],
            [
                'name' => 'Kasir 2 WarungGo',
                'password' => Hash::make('password123'),
                'role' => 'kasir',
                'phone' => '081234567893',
            ]
        );
    }
}
