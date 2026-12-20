<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $barito = Store::where('code', 'BRT')->first();
        $kerobokan = Store::where('code', 'KRB')->first();

        $users = [
            [
                'name' => 'Pemilik Ilsproject',
                'email' => 'owner@ilsproject.local',
                'password' => Hash::make('password'),
                'role' => UserRole::Owner,
                'store_id' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Karyawan Toko Barito',
                'email' => 'barito@ilsproject.local',
                'password' => Hash::make('password'),
                'role' => UserRole::Employee,
                'store_id' => $barito?->id,
                'is_active' => true,
            ],
            [
                'name' => 'Karyawan Toko Kerobokan',
                'email' => 'kerobokan@ilsproject.local',
                'password' => Hash::make('password'),
                'role' => UserRole::Employee,
                'store_id' => $kerobokan?->id,
                'is_active' => true,
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                $user
            );
        }
    }
}
