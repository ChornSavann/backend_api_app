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

        $baseProducts = [
            ['iPhone 16 Pro 256GB', 'Smartphones', 'apple', 'pc', 'PRD-IPH16P-256', '8800000000011', 980.00, 1149.00, 5, 'products/iphone-16-pro.png', 'Apple iPhone 16 Pro 256GB factory unlocked.'],
            ['Galaxy S25 Ultra 256GB', 'Smartphones', 'samsung', 'pc', 'PRD-S25U-256', '8800000000028', 940.00, 1099.00, 5, 'products/galaxy-s25-ultra.png', 'Samsung Galaxy S25 Ultra with S Pen.'],
            ['ASUS ROG Zephyrus G14', 'Laptops', 'asus', 'pc', 'PRD-ROG-G14', '8800000000035', 1350.00, 1599.00, 3, 'products/rog-zephyrus-g14.png', 'Compact gaming laptop with high-refresh display.'],
            ['MSI MAG B760 Tomahawk WiFi', 'PC Components', 'msi', 'pc', 'PRD-MSI-B760', '8800000000042', 175.00, 219.00, 4, 'products/msi-b760.png', 'DDR5 ATX motherboard with Wi-Fi and 2.5G LAN.'],
            ['Lenovo ThinkPad X1 Carbon', 'Laptops', 'lenovo', 'pc', 'PRD-TP-X1C', '8800000000059', 1220.00, 1449.00, 2, 'products/thinkpad-x1.png', 'Lightweight business ultrabook.'],
            ['Logitech MX Master 3S', 'Peripherals', 'logitech', 'pc', 'PRD-LOG-MX3S', '8800000000066', 78.00, 99.00, 6, 'products/mx-master-3s.png', 'Wireless ergonomic mouse with quiet clicks.'],
        ];

        $extraProducts = [
            ['MacBook Air 13 M4 16GB 256GB', 'Laptops', 'apple', 'pc', 'PRD-MBA-M4-13', '8800000000073', 890.00, 1049.00, 4, 'products/mba-m4-13.png', 'Apple MacBook Air 13-inch with M4 chip.'],
            ['MacBook Pro 14 M4 Pro 512GB', 'Laptops', 'apple', 'pc', 'PRD-MBP-M4P-14', '8800000000080', 1720.00, 1999.00, 2, 'products/mbp-m4-14.png', 'Apple MacBook Pro 14-inch for pro workflows.'],
            ['iPad Air 11 M3 128GB', 'Smartphones', 'apple', 'pc', 'PRD-IPAD-M3-128', '8800000000097', 510.00, 599.00, 5, 'products/ipad-air-m3.png', 'Apple iPad Air 11-inch Wi-Fi tablet.'],
            ['AirPods Pro 2 USB-C', 'Peripherals', 'apple', 'pc', 'PRD-APP2-USBC', '8800000000103', 185.00, 249.00, 8, 'products/airpods-pro-2.png', 'Active noise cancellation wireless earbuds.'],
            ['Magic Keyboard Touch ID', 'Peripherals', 'apple', 'pc', 'PRD-MKB-TID', '8800000000110', 120.00, 149.00, 5, 'products/magic-keyboard.png', 'Wireless keyboard with Touch ID.'],
            ['Galaxy S25 256GB', 'Smartphones', 'samsung', 'pc', 'PRD-S25-256', '8800000000127', 680.00, 799.00, 5, 'products/galaxy-s25.png', 'Compact flagship Android smartphone.'],
            ['Galaxy A55 5G 256GB', 'Smartphones', 'samsung', 'pc', 'PRD-A55-256', '8800000000134', 320.00, 399.00, 6, 'products/galaxy-a55.png', 'Mid-range 5G smartphone with AMOLED display.'],
            ['Galaxy Tab S9 FE 128GB', 'Smartphones', 'samsung', 'pc', 'PRD-TABS9FE', '8800000000141', 350.00, 449.00, 4, 'products/tab-s9-fe.png', 'Tablet with S Pen included.'],
            ['Samsung Odyssey G5 27 Monitor', 'Monitors', 'samsung', 'pc', 'PRD-ODY-G5-27', '8800000000158', 230.00, 299.00, 4, 'products/odyssey-g5-27.png', '27-inch QHD 165Hz curved gaming monitor.'],
            ['Samsung 990 PRO NVMe 1TB', 'PC Components', 'samsung', 'pc', 'PRD-990PRO-1TB', '8800000000165', 85.00, 115.00, 10, 'products/990-pro-1tb.png', 'PCIe 4.0 NVMe M.2 SSD.'],
            ['Samsung 990 PRO NVMe 2TB', 'PC Components', 'samsung', 'pc', 'PRD-990PRO-2TB', '8800000000172', 148.00, 189.00, 6, 'products/990-pro-2tb.png', 'High-capacity PCIe 4.0 NVMe SSD.'],
            ['Samsung T7 Shield SSD 1TB', 'PC Components', 'samsung', 'pc', 'PRD-T7S-1TB', '8800000000189', 79.00, 109.00, 8, 'products/t7-shield-1tb.png', 'Rugged USB 3.2 portable SSD.'],
            ['ASUS TUF Gaming A15', 'Laptops', 'asus', 'pc', 'PRD-TUF-A15', '8800000000196', 920.00, 1099.00, 4, 'products/tuf-a15.png', 'Durable gaming laptop with 144Hz panel.'],
            ['ASUS Zenbook 14 OLED', 'Laptops', 'asus', 'pc', 'PRD-ZEN-14', '8800000000202', 860.00, 1029.00, 3, 'products/zenbook-14.png', 'Slim OLED ultrabook for professionals.'],
            ['ASUS Prime Z790-P WiFi', 'PC Components', 'asus', 'pc', 'PRD-Z790P-WIFI', '8800000000219', 195.00, 245.00, 4, 'products/prime-z790.png', 'ATX motherboard with Wi-Fi 6E.'],
            ['ASUS Dual RTX 4070 Super 12GB', 'PC Components', 'asus', 'pc', 'PRD-RTX4070S', '8800000000226', 540.00, 629.00, 3, 'products/rtx-4070s.png', 'Dual-fan graphics card for 1440p gaming.'],
            ['ASUS TUF VG27AQ3A Monitor', 'Monitors', 'asus', 'pc', 'PRD-VG27AQ3A', '8800000000233', 210.00, 269.00, 5, 'products/vg27aq3a.png', '27-inch QHD 180Hz IPS gaming monitor.'],
            ['ASUS RT-AX86U Pro Router', 'Networking', 'asus', 'pc', 'PRD-AX86U-PRO', '8800000000240', 215.00, 269.00, 4, 'products/rt-ax86u.png', 'Wi-Fi 6 dual-band gaming router.'],
            ['MSI Katana 15 B13V', 'Laptops', 'msi', 'pc', 'PRD-KAT-15', '8800000000257', 890.00, 1079.00, 3, 'products/katana-15.png', '15.6-inch gaming laptop with RTX graphics.'],
            ['MSI MPG A850G PCIE5 PSU', 'PC Components', 'msi', 'pc', 'PRD-A850G-PSU', '8800000000264', 112.00, 145.00, 6, 'products/a850g-psu.png', '850W 80+ Gold modular power supply.'],
            ['MSI MAG CoreLiquid 240R', 'PC Components', 'msi', 'pc', 'PRD-CL-240R', '8800000000271', 82.00, 109.00, 5, 'products/coreliquid-240r.png', '240mm AIO liquid CPU cooler.'],
            ['MSI RTX 4060 Ventus 2X 8GB', 'PC Components', 'msi', 'pc', 'PRD-RTX4060-V2', '8800000000288', 265.00, 319.00, 5, 'products/rtx-4060-v2.png', 'Compact dual-fan GeForce RTX graphics card.'],
            ['MSI G274F Monitor', 'Monitors', 'msi', 'pc', 'PRD-G274F', '8800000000295', 145.00, 189.00, 5, 'products/msi-g274f.png', '27-inch FHD 180Hz Rapid IPS monitor.'],
            ['Lenovo Legion 5 Pro 16', 'Laptops', 'lenovo', 'pc', 'PRD-LEG-5P-16', '8800000000301', 1290.00, 1529.00, 3, 'products/legion-5-pro.png', '16-inch QHD+ gaming laptop.'],
            ['Lenovo IdeaPad Slim 5 14', 'Laptops', 'lenovo', 'pc', 'PRD-IPS5-14', '8800000000318', 610.00, 739.00, 5, 'products/ideapad-slim-5.png', 'Everyday thin laptop for students and office.'],
            ['Lenovo ThinkCentre Neo 50s', 'Laptops', 'lenovo', 'pc', 'PRD-TC-NEO50S', '8800000000325', 520.00, 649.00, 3, 'products/thinkcentre-neo.png', 'Small form factor desktop PC.'],
            ['Lenovo L24i-4A Monitor', 'Monitors', 'lenovo', 'pc', 'PRD-L24I-4A', '8800000000332', 105.00, 139.00, 6, 'products/l24i-4a.png', '23.8-inch FHD 100Hz IPS monitor.'],
            ['Logitech G Pro X Superlight 2', 'Peripherals', 'logitech', 'pc', 'PRD-GPX-SL2', '8800000000349', 125.00, 159.00, 6, 'products/gpx-sl2.png', 'Ultra-lightweight wireless esports mouse.'],
            ['Logitech MX Keys S', 'Peripherals', 'logitech', 'pc', 'PRD-MX-KEYSS', '8800000000356', 92.00, 119.00, 5, 'products/mx-keys-s.png', 'Low-profile wireless backlit keyboard.'],
            ['Logitech C920s Pro Webcam', 'Peripherals', 'logitech', 'pc', 'PRD-C920S', '8800000000363', 52.00, 69.00, 8, 'products/c920s.png', 'Full HD 1080p webcam with privacy shutter.'],
            ['Logitech G733 Headset', 'Peripherals', 'logitech', 'pc', 'PRD-G733', '8800000000370', 108.00, 139.00, 5, 'products/g733.png', 'Wireless RGB gaming headset.'],
            ['Kingston Fury Beast DDR5 32GB', 'PC Components', 'samsung', 'pc', 'PRD-DDR5-32GB', '8800000000387', 95.00, 129.00, 8, 'products/ddr5-32gb.png', 'Dual-channel 6000MT/s DDR5 RAM kit.'],
            ['Kingston NV3 NVMe SSD 1TB', 'PC Components', 'samsung', 'pc', 'PRD-NV3-1TB', '8800000000394', 54.00, 75.00, 12, 'products/nv3-1tb.png', 'Budget-friendly PCIe 4.0 M.2 SSD.'],
            ['Dell UltraSharp U2724D', 'Monitors', 'lenovo', 'pc', 'PRD-U2724D', '8800000000400', 340.00, 429.00, 4, 'products/u2724d.png', '27-inch QHD 120Hz IPS Black monitor.'],
            ['TP-Link Archer AX73 Router', 'Networking', 'asus', 'pc', 'PRD-AX73', '8800000000417', 78.00, 105.00, 7, 'products/ax73.png', 'AX5400 dual-band Gigabit Wi-Fi 6 router.'],
            ['TP-Link Deco X50 Mesh 3-Pack', 'Networking', 'asus', 'pc', 'PRD-DECO-X50-3', '8800000000424', 175.00, 229.00, 4, 'products/deco-x50-3.png', 'Whole-home Wi-Fi 6 mesh system.'],
            ['TP-Link TL-SG108E Switch', 'Networking', 'asus', 'pc', 'PRD-SG108E', '8800000000431', 26.00, 39.00, 10, 'products/sg108e.png', '8-port Gigabit easy smart switch.'],
            ['MikroTik hEX S RB760iGS', 'Networking', 'asus', 'pc', 'PRD-RB760IGS', '8800000000448', 55.00, 75.00, 5, 'products/rb760igs.png', '5-port Gigabit Ethernet router with SFP.'],
            ['Ubiquiti UniFi U6 Lite AP', 'Networking', 'asus', 'pc', 'PRD-U6-LITE', '8800000000455', 89.00, 119.00, 6, 'products/u6-lite.png', 'Compact Wi-Fi 6 ceiling access point.'],
            ['Cat6 Ethernet Cable 10m', 'Networking', 'logitech', 'm', 'PRD-CAT6-10M', '8800000000462', 5.50, 9.50, 15, 'products/cat6-10m.png', 'Shielded Gigabit patch cable.'],
            ['Thermal Paste 4g Tube', 'PC Components', 'msi', 'pc', 'PRD-TP-4G', '8800000000479', 4.50, 8.90, 20, 'products/thermal-paste.png', 'High-conductivity CPU/GPU thermal compound.'],
            ['HDMI 2.1 Cable 2m', 'Peripherals', 'logitech', 'pc', 'PRD-HDMI21-2M', '8800000000486', 6.00, 12.00, 15, 'products/hdmi21-2m.png', '8K 60Hz / 4K 120Hz braided cable.'],
            ['USB-C Hub 7-in-1 Adapter', 'Peripherals', 'apple', 'pc', 'PRD-USBC-7IN1', '8800000000493', 24.00, 39.00, 8, 'products/usbc-hub.png', 'HDMI, USB-A, SD card reader, and PD charging.'],
            ['Laptop Sleeve 15.6 Inch', 'Peripherals', 'lenovo', 'pc', 'PRD-SLV-156', '8800000000509', 11.00, 19.00, 10, 'products/sleeve-156.png', 'Water-resistant padded notebook sleeve.'],
        ];

        $rows = array_merge($baseProducts, $extraProducts);

        foreach ($rows as [$name, $categoryName, $brandSlug, $unitShort, $sku, $barcode, $costPrice, $sellingPrice, $alertQty, $image, $description]) {
            $slug = Str::slug($name . '-' . $sku);
            $existing = DB::table('products')->where('sku', $sku)->first();

            DB::table('products')->updateOrInsert(
                ['sku' => $sku],
                [
                    'name' => $name,
                    'slug' => $slug,
                    'category_id' => $categories[$categoryName] ?? $fallbackCategoryId,
                    'brand_id' => $brands[$brandSlug] ?? $fallbackBrandId,
                    'unit_id' => $units[$unitShort] ?? $fallbackUnitId,
                    'barcode' => $barcode,
                    'cost_price' => $costPrice,
                    'selling_price' => $sellingPrice,
                    'stock_quantity' => $existing ? $existing->stock_quantity : 0,
                    'alert_quantity' => $alertQty,
                    'image' => $image,
                    'description' => $description,
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $existing ? $existing->created_at : $now,
                ]
            );
        }
    }
}