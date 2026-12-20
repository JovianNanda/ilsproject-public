<?php

namespace Database\Seeders;

use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductVariantSeeder extends Seeder
{
    public function run(): void
    {
        $productColorMap = [
            // Category 1: Sandal Flat
            'Oliv' => ['Coffee', 'Cream', 'Black'],
            'Donna' => ['Coffee', 'Cream', 'Black'],
            'Harvey' => ['Coffee', 'Cream', 'Black'],
            'Issa' => ['Coffee', 'White', 'Black'],
            'Zoya' => ['Coffee', 'Cream', 'Black'],
            'Lora' => ['Coffee', 'Cream'],
            'Jolly' => ['Cream', 'Silver', 'Coffee'],
            'Hira' => ['Coffee', 'Cream', 'Black'],

            // Category 2: Sandal 2cm
            'Becca' => ['Black', 'Coffee', 'White'],
            'Filla' => ['Silver', 'Black', 'Cream'],
            'Milla' => ['Silver', 'Black', 'Cream'],
            'Hely' => ['Coffee', 'White'],
            'Anna' => ['Silver', 'Black', 'Cream'],
            'Giya' => ['Coffee', 'White'],

            // Category 3: Heels
            'Gisel' => ['Sweet Nude', 'White', 'Black'],
            'Medy' => ['Stone', 'Caramel'],
            'Ery' => ['Caramel', 'Wine'],
            'Xiera' => ['Silver', 'White'],
            'Luna' => ['White', 'Coffee'],
            'Rossa' => ['White', 'Silver'],
            'Feya' => ['White', 'Bronze', 'Silver'],
        ];

        $products = Product::all()->keyBy('name');
        $colors = Color::all()->keyBy('name');
        $sizes = Size::ordered()->get();

        DB::transaction(function () use ($productColorMap, $products, $colors, $sizes): void {
            foreach ($productColorMap as $productName => $colorNames) {
                $product = $products->get($productName);
                if (! $product) {
                    throw new \RuntimeException("Missing product [{$productName}] while seeding variants.");
                }

                foreach ($colorNames as $colorName) {
                    $color = $colors->get($colorName);
                    if (! $color) {
                        throw new \RuntimeException("Missing color [{$colorName}] while seeding variants.");
                    }

                    foreach ($sizes as $size) {
                        $sku = "{$product->code}-{$color->code}-{$size->name}";

                        ProductVariant::firstOrCreate(
                            [
                                'product_id' => $product->id,
                                'color_id' => $color->id,
                                'size_id' => $size->id,
                            ],
                            [
                                'sku' => $sku,
                                'is_active' => true,
                            ]
                        );
                    }
                }
            }
        });
    }
}
