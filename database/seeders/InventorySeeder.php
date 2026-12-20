<?php

namespace Database\Seeders;

use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $stores = Store::all();
        $variants = ProductVariant::all();

        DB::transaction(function () use ($stores, $variants): void {
            foreach ($variants as $variant) {
                foreach ($stores as $store) {
                    Inventory::firstOrCreate(
                        [
                            'product_variant_id' => $variant->id,
                            'store_id' => $store->id,
                        ],
                        [
                            'quantity' => 0,
                            'minimum_stock' => 0,
                        ]
                    );
                }
            }
        });
    }
}
