<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $categories = [
            [
                'name' => 'Laptops',
                'description' => 'Ultrabooks, business notebooks, and gaming laptops.',
                'image' => 'categories/laptops.png',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Smartphones',
                'description' => 'Android and iOS phones with accessories.',
                'image' => 'categories/smartphones.png',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'PC Components',
                'description' => 'Processors, motherboards, GPUs, RAM, and NVMe SSDs.',
                'image' => 'categories/pc-components.png',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Monitors',
                'description' => 'IPS, OLED, and high-refresh-rate desktop displays.',
                'image' => 'categories/monitors.png',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Peripherals',
                'description' => 'Mechanical keyboards, mice, headsets, and webcams.',
                'image' => 'categories/peripherals.png',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Networking',
                'description' => 'Routers, managed switches, access points, and cables.',
                'image' => 'categories/networking.png',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($categories as $category) {
            DB::table('category')->updateOrInsert(
                ['name' => $category['name']],
                [
                    'description' => $category['description'],
                    'image' => $category['image'],
                    'updated_at' => $category['updated_at'],
                    'created_at' => DB::raw('COALESCE(created_at, VALUES(created_at))'),
                ]
            );
        }
    }
}