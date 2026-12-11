<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $brands = [
            [
                'name' => 'Apple',
                'slug' => Str::slug('Apple'),
                'description' => 'Consumer electronics, smartphones, laptops, and accessories.',
                'logo' => 'brands/apple.png',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Samsung',
                'slug' => Str::slug('Samsung'),
                'description' => 'Galaxy smartphones, displays, storage, and home appliances.',
                'logo' => 'brands/samsung.png',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'ASUS',
                'slug' => Str::slug('ASUS'),
                'description' => 'Motherboards, graphics cards, ROG gaming laptops, and monitors.',
                'logo' => 'brands/asus.png',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'MSI',
                'slug' => Str::slug('MSI'),
                'description' => 'Gaming hardware, cooling solutions, and creator notebooks.',
                'logo' => 'brands/msi.png',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Lenovo',
                'slug' => Str::slug('Lenovo'),
                'description' => 'ThinkPad, Yoga, and Legion laptops for work and gaming.',
                'logo' => 'brands/lenovo.png',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Logitech',
                'slug' => Str::slug('Logitech'),
                'description' => 'Keyboards, mice, webcams, and audio peripherals.',
                'logo' => 'brands/logitech.png',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($brands as $brand) {
            DB::table('brands')->updateOrInsert(
                ['slug' => $brand['slug']],
                [
                    'name' => $brand['name'],
                    'description' => $brand['description'],
                    'logo' => $brand['logo'],
                    'updated_at' => $brand['updated_at'],
                    'created_at' => DB::raw('COALESCE(created_at, VALUES(created_at))'),
                ]
            );
        }
    }
}