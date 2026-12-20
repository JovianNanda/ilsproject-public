<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = ProductCategory::all()->keyBy('slug');

        $catalog = [
            'sandal-flat' => [
                ['name' => 'Oliv', 'code' => 'OLIV'],
                ['name' => 'Donna', 'code' => 'DONN'],
                ['name' => 'Harvey', 'code' => 'HARV'],
                ['name' => 'Issa', 'code' => 'ISSA'],
                ['name' => 'Zoya', 'code' => 'ZOYA'],
                ['name' => 'Lora', 'code' => 'LORA'],
                ['name' => 'Jolly', 'code' => 'JOLL'],
                ['name' => 'Hira', 'code' => 'HIRA'],
            ],
            'sandal-2cm' => [
                ['name' => 'Becca', 'code' => 'BECC'],
                ['name' => 'Filla', 'code' => 'FILL'],
                ['name' => 'Milla', 'code' => 'MILL'],
                ['name' => 'Hely', 'code' => 'HELY'],
                ['name' => 'Anna', 'code' => 'ANNA'],
                // Giya appeared twice in the original business data; treated as one product model.
                ['name' => 'Giya', 'code' => 'GIYA'],
            ],
            'heels' => [
                ['name' => 'Gisel', 'code' => 'GISE'],
                ['name' => 'Medy', 'code' => 'MEDY'],
                ['name' => 'Ery', 'code' => 'ERY'],
                ['name' => 'Xiera', 'code' => 'XIER'],
                ['name' => 'Luna', 'code' => 'LUNA'],
                ['name' => 'Rossa', 'code' => 'ROSS'],
                ['name' => 'Feya', 'code' => 'FEYA'],
            ],
        ];

        foreach ($catalog as $categorySlug => $products) {
            $category = $categories->get($categorySlug);
            if (! $category) {
                throw new \RuntimeException("Missing category [{$categorySlug}] while seeding products.");
            }

            foreach ($products as $product) {
                Product::updateOrCreate(
                    [
                        'product_category_id' => $category->id,
                        'name' => $product['name'],
                    ],
                    [
                        'code' => $product['code'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
