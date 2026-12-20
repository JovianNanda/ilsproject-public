<?php

namespace Database\Seeders;

use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

class ProductCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Sandal Flat',
                'slug' => 'sandal-flat',
                'description' => 'Flat sandal models across sizes 36 to 42.',
            ],
            [
                'name' => 'Sandal 2cm',
                'slug' => 'sandal-2cm',
                'description' => '2cm heel sandal models across sizes 36 to 42.',
            ],
            [
                'name' => 'Heels',
                'slug' => 'heels',
                'description' => 'Heels sandal models across sizes 36 to 42.',
            ],
        ];

        foreach ($categories as $category) {
            ProductCategory::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
