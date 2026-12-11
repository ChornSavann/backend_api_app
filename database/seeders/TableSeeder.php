<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TableSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $tables = [
            ['name' => 'T-01', 'zone' => 'Main Hall', 'capacity' => 2, 'status' => 'available', 'is_active' => true],
            ['name' => 'T-02', 'zone' => 'Main Hall', 'capacity' => 2, 'status' => 'available', 'is_active' => true],
            ['name' => 'T-03', 'zone' => 'Main Hall', 'capacity' => 4, 'status' => 'available', 'is_active' => true],
            ['name' => 'T-04', 'zone' => 'Main Hall', 'capacity' => 4, 'status' => 'available', 'is_active' => true],
            ['name' => 'T-05', 'zone' => 'Main Hall', 'capacity' => 6, 'status' => 'available', 'is_active' => true],
            ['name' => 'T-06', 'zone' => 'Window',    'capacity' => 2, 'status' => 'available', 'is_active' => true],
            ['name' => 'T-07', 'zone' => 'Window',    'capacity' => 4, 'status' => 'available', 'is_active' => true],
            ['name' => 'T-08', 'zone' => 'Patio',     'capacity' => 4, 'status' => 'available', 'is_active' => true],
            ['name' => 'VIP-1', 'zone' => 'VIP Room', 'capacity' => 8, 'status' => 'available', 'is_active' => true],
            ['name' => 'VIP-2', 'zone' => 'VIP Room', 'capacity' => 10, 'status' => 'available', 'is_active' => true],
        ];

        foreach ($tables as $table) {
            $existing = DB::table('tables')->where('name', $table['name'])->first();

            DB::table('tables')->updateOrInsert(
                ['name' => $table['name']],
                [
                    'zone' => $table['zone'],
                    'capacity' => $table['capacity'],
                    'status' => $existing ? $existing->status : $table['status'],
                    'is_active' => $table['is_active'],
                    'updated_at' => $now,
                    'created_at' => $existing ? $existing->created_at : $now,
                ]
            );
        }
    }
}