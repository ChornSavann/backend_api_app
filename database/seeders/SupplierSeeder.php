<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $suppliers = [
            [
                'name' => 'Sokha Distribution',
                'company' => 'Sokha Tech Distribution Co., Ltd.',
                'contact_name' => 'Dara Sokha',
                'phone' => '+855 12 451 890',
                'email' => 'sales@sokhatech.example.com',
                'website' => 'https://sokhatech.example.com',
                'address' => 'St. 271, Sangkat Boeng Tumpun, Phnom Penh',
                'is_active' => true,
            ],
            [
                'name' => 'Mekong IT Supply',
                'company' => 'Mekong Computer & Parts Import',
                'contact_name' => 'Sophea Chan',
                'phone' => '+855 15 882 310',
                'email' => 'orders@mekongit.example.com',
                'website' => 'https://mekongit.example.com',
                'address' => 'Monivong Blvd, Sangkat Boeng Keng Kang 1, Phnom Penh',
                'is_active' => true,
            ],
            [
                'name' => 'Apex Mobile Wholesale',
                'company' => 'Apex Telecom Cambodia',
                'contact_name' => 'Vanna Keo',
                'phone' => '+855 17 604 225',
                'email' => 'wholesale@apextelecom.example.com',
                'website' => 'https://apextelecom.example.com',
                'address' => 'Mao Tse Tung Blvd, Khan Chamkar Mon, Phnom Penh',
                'is_active' => true,
            ],
            [
                'name' => 'NetCore Hardware',
                'company' => 'NetCore Enterprise Solutions',
                'contact_name' => 'Rithy Meas',
                'phone' => '+855 77 319 640',
                'email' => 'supply@netcore.example.com',
                'website' => 'https://netcore.example.com',
                'address' => 'Russian Confed Blvd, Sangkat Teuk Thla, Phnom Penh',
                'is_active' => true,
            ],
            [
                'name' => 'PixelGear Peripherals',
                'company' => 'PixelGear Trading',
                'contact_name' => 'Bopha Lim',
                'phone' => '+855 96 512 778',
                'email' => 'info@pixelgear.example.com',
                'website' => 'https://pixelgear.example.com',
                'address' => 'St. 182, Sangkat Veal Vong, Phnom Penh',
                'is_active' => true,
            ],
        ];

        foreach ($suppliers as $supplier) {
            $existing = DB::table('suppliers')->where('email', $supplier['email'])->first();

            DB::table('suppliers')->updateOrInsert(
                ['email' => $supplier['email']],
                [
                    'name' => $supplier['name'],
                    'company' => $supplier['company'],
                    'contact_name' => $supplier['contact_name'],
                    'phone' => $supplier['phone'],
                    'website' => $supplier['website'],
                    'address' => $supplier['address'],
                    'is_active' => $supplier['is_active'],
                    'updated_at' => $now,
                    'created_at' => $existing ? $existing->created_at : $now,
                ]
            );
        }
    }
}