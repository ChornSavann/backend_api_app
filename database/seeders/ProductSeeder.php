<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $categories = DB::table('category')->pluck('id', 'name');
        $brands = DB::table('brands')->pluck('id', 'slug');
        $units = DB::table('units')->pluck('id', 'short_name');

        $fallbackCategoryId = $categories->first();
        $fallbackBrandId = $brands->first();
        $fallbackUnitId = $units->first();

        if (! $fallbackCategoryId || ! $fallbackBrandId || ! $fallbackUnitId) {
            $this->command?->warn('Skipping ProductSeeder: seed category, brands, and units first.');
            return;
        }

        $products = [
            [
                'name' => 'iPhone 16 Pro 256GB',
                'category_id' => $categories['Smartphones'] ?? $fallbackCategoryId,
                'brand_id' => $brands['apple'] ?? $fallbackBrandId,
                'unit_id' => $units['pc'] ?? $fallbackUnitId,
                'sku' => 'PRD-IPH16P-256',
                'barcode' => '8800000000011',
                'cost_price' => 980.00,
                'selling_price' => 1149.00,
                'stock_quantity' => 0,
                'alert_quantity' => 5,
                'image' => 'products/iphone-16-pro.png',
                'description' => 'Apple iPhone 16 Pro 256GB factory unlocked.',
                'is_active' => true,
            ],
            [
                'name' => 'Galaxy S25 Ultra 256GB',
                'category_id' => $categories['Smartphones'] ?? $fallbackCategoryId,
                'brand_id' => $brands['samsung'] ?? $fallbackBrandId,
                'unit_id' => $units['pc'] ?? $fallbackUnitId,
                'sku' => 'PRD-S25U-256',
                'barcode' => '8800000000028',
                'cost_price' => 940.00,
                'selling_price' => 1099.00,
                'stock_quantity' => 0,
                'alert_quantity' => 5,
                'image' => 'products/galaxy-s25-ultra.png',
                'description' => 'Samsung Galaxy S25 Ultra with S Pen.',
                'is_active' => true,
            ],
            [
                'name' => 'ASUS ROG Zephyrus G14',
                'category_id' => $categories['Laptops'] ?? $fallbackCategoryId,
                'brand_id' => $brands['asus'] ?? $fallbackBrandId,
                'unit_id' => $units['pc'] ?? $fallbackUnitId,
                'sku' => 'PRD-ROG-G14',
                'barcode' => '8800000000035',
                'cost_price' => 1350.00,
                'selling_price' => 1599.00,
                'stock_quantity' => 0,
                'alert_quantity' => 3,
                'image' => 'products/rog-zephyrus-g14.png',
                'description' => 'Compact gaming laptop with high-refresh display.',
                'is_active' => true,
            ],
            [
                'name' => 'MSI MAG B760 Tomahawk WiFi',
                'category_id' => $categories['PC Components'] ?? $fallbackCategoryId,
                'brand_id' => $brands['msi'] ?? $fallbackBrandId,
                'unit_id' => $units['pc'] ?? $fallbackUnitId,
                'sku' => 'PRD-MSI-B760',
                'barcode' => '8800000000042',
                'cost_price' => 175.00,
                'selling_price' => 219.00,
                'stock_quantity' => 0,
                'alert_quantity' => 4,
                'image' => 'products/msi-b760.png',
                'description' => 'DDR5 ATX motherboard with Wi-Fi and 2.5G LAN.',
                'is_active' => true,
            ],
            [
                'name' => 'Lenovo ThinkPad X1 Carbon',
                'category_id' => $categories['Laptops'] ?? $fallbackCategoryId,
                'brand_id' => $brands['lenovo'] ?? $fallbackBrandId,
                'unit_id' => $units['pc'] ?? $fallbackUnitId,
                'sku' => 'PRD-TP-X1C',
                'barcode' => '8800000000059',
                'cost_price' => 1220.00,
                'selling_price' => 1449.00,
                'stock_quantity' => 0,
                'alert_quantity' => 2,
                'image' => 'products/thinkpad-x1.png',
                'description' => 'Lightweight business ultrabook.',
                'is_active' => true,
            ],
            [
                'name' => 'Logitech MX Master 3S',
                'category_id' => $categories['Peripherals'] ?? $fallbackCategoryId,
                'brand_id' => $brands['logitech'] ?? $fallbackBrandId,
                'unit_id' => $units['pc'] ?? $fallbackUnitId,
                'sku' => 'PRD-LOG-MX3S',
                'barcode' => '8800000000066',
                'cost_price' => 78.00,
                'selling_price' => 99.00,
                'stock_quantity' => 0,
                'alert_quantity' => 6,
                'image' => 'products/mx-master-3s.png',
                'description' => 'Wireless ergonomic mouse with quiet clicks.',
                'is_active' => true,
            ],
        ];

        foreach ($products as $product) {
            $slug = Str::slug($product['name'] . '-' . $product['sku']);
            $existing = DB::table('products')->where('sku', $product['sku'])->first();

            DB::table('products')->updateOrInsert(
                ['sku' => $product['sku']],
                [
                    'name' => $product['name'],
                    'slug' => $slug,
                    'category_id' => $product['category_id'],
                    'brand_id' => $product['brand_id'],
                    'unit_id' => $product['unit_id'],
                    'barcode' => $product['barcode'],
                    'cost_price' => $product['cost_price'],
                    'selling_price' => $product['selling_price'],
                    // Keep existing stock if the row already exists; default to 0 for new rows
                    'stock_quantity' => $existing ? $existing->stock_quantity : 0,
                    'alert_quantity' => $product['alert_quantity'],
                    'image' => $product['image'],
                    'description' => $product['description'],
                    'is_active' => $product['is_active'],
                    'updated_at' => $now,
                    'created_at' => $existing ? $existing->created_at : $now,
                ]
            );
        }
    }
}