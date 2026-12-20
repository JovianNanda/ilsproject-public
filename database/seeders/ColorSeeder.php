<?php

namespace Database\Seeders;

use App\Models\Color;
use Illuminate\Database\Seeder;

class ColorSeeder extends Seeder
{
    public function run(): void
    {
        $colors = [
            ['name' => 'Coffee', 'code' => 'COF', 'hex_code' => '#6F4E37'],
            ['name' => 'Cream', 'code' => 'CRM', 'hex_code' => '#EFE3C8'],
            ['name' => 'Black', 'code' => 'BLK', 'hex_code' => '#1F2937'],
            ['name' => 'White', 'code' => 'WHT', 'hex_code' => '#F9FAFB'],
            ['name' => 'Silver', 'code' => 'SLV', 'hex_code' => '#C0C5CE'],
            ['name' => 'Sweet Nude', 'code' => 'SND', 'hex_code' => '#E3BC9A'],
            ['name' => 'Stone', 'code' => 'STN', 'hex_code' => '#A8A29E'],
            ['name' => 'Caramel', 'code' => 'CML', 'hex_code' => '#C68B59'],
            ['name' => 'Wine', 'code' => 'WIN', 'hex_code' => '#722F37'],
            ['name' => 'Bronze', 'code' => 'BRZ', 'hex_code' => '#8C6239'],
        ];

        foreach ($colors as $color) {
            Color::updateOrCreate(
                ['name' => $color['name']],
                $color
            );
        }
    }
}
