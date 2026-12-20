<?php

namespace Database\Seeders;

use App\Models\Size;
use Illuminate\Database\Seeder;

class SizeSeeder extends Seeder
{
    public function run(): void
    {
        $sizes = ['36', '37', '38', '39', '40', '41', '42'];

        foreach ($sizes as $index => $size) {
            Size::updateOrCreate(
                ['name' => $size],
                ['sort_order' => $index + 1]
            );
        }
    }
}
