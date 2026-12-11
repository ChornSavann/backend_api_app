<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StoreSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $stores = [
            [
                'name' => 'Savann POS Main Branch',
                'address' => 'St. 271, Sangkat Boeng Tumpun, Khan Meanchey, Phnom Penh',
                'phone' => '+855 12 701 400',
                'email' => 'main@savannpos.example.com',
                'website' => 'https://savannpos.example.com',
                'logo' => 'stores/main-branch.png',
                'description' => 'Primary retail showroom, POS counter, and central warehouse.',
            ],
            [
                'name' => 'Savann POS BKK1 Branch',
                'address' => 'Norodom Blvd, Sangkat Boeng Keng Kang 1, Khan Boeng Keng Kang, Phnom Penh',
                'phone' => '+855 15 701 401',
                'email' => 'bkk1@savannpos.example.com',
                'website' => 'https://savannpos.example.com/bkk1',
                'logo' => 'stores/bkk1-branch.png',
                'description' => 'Downtown express branch for smartphones, laptops, and accessories.',
            ],
            [
                'name' => 'Savann POS Toul Kork Branch',
                'address' => 'St. 598, Sangkat Boeng Kak 2, Khan Toul Kork, Phnom Penh',
                'phone' => '+855 17 701 402',
                'email' => 'tk@savannpos.example.com',
                'website' => 'https://savannpos.example.com/tk',
                'logo' => 'stores/tk-branch.png',
                'description' => 'Secondary branch serving PC builders, students, and walk-in orders.',
            ],
        ];

        foreach ($stores as $store) {
            $existing = DB::table('stores')->where('email', $store['email'])->first();

            DB::table('stores')->updateOrInsert(
                ['email' => $store['email']],
                [
                    'name' => $store['name'],
                    'address' => $store['address'],
                    'phone' => $store['phone'],
                    'website' => $store['website'],
                    'logo' => $store['logo'],
                    'description' => $store['description'],
                    'updated_at' => $now,
                    'created_at' => $existing ? $existing->created_at : $now,
                ]
            );
        }
    }
}