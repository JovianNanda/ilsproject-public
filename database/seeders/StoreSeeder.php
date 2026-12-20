<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    public function run(): void
    {
        $stores = [
            [
                'name' => 'Toko Barito',
                'code' => 'BRT',
                'address' => 'Jl. Tukad Barito Barat No. 22, Denpasar',
                'is_active' => true,
            ],
            [
                'name' => 'Toko Kerobokan',
                'code' => 'KRB',
                'address' => 'Jl. Raya Canggu No. 123, Kerobokan',
                'is_active' => true,
            ],
        ];

        foreach ($stores as $store) {
            Store::updateOrCreate(
                ['code' => $store['code']],
                $store
            );
        }
    }
}
