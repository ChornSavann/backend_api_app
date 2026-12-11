<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // 1) Seed base units first so we can resolve their IDs for sub-units
        $baseUnits = [
            [
                'name' => 'Piece',
                'short_name' => 'pc',
                'base_unit_id' => null,
                'operator' => '*',
                'value' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Kilogram',
                'short_name' => 'kg',
                'base_unit_id' => null,
                'operator' => '*',
                'value' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Liter',
                'short_name' => 'l',
                'base_unit_id' => null,
                'operator' => '*',
                'value' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Meter',
                'short_name' => 'm',
                'base_unit_id' => null,
                'operator' => '*',
                'value' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($baseUnits as $unit) {
            DB::table('units')->updateOrInsert(
                ['short_name' => $unit['short_name']],
                [
                    'name' => $unit['name'],
                    'base_unit_id' => $unit['base_unit_id'],
                    'operator' => $unit['operator'],
                    'value' => $unit['value'],
                    'updated_at' => $unit['updated_at'],
                    'created_at' => DB::raw('COALESCE(created_at, VALUES(created_at))'),
                ]
            );
        }

        $ids = DB::table('units')
            ->whereIn('short_name', ['pc', 'kg', 'l', 'm'])
            ->pluck('id', 'short_name');

        // 2) Seed derived / sub-units linked to base_unit_id
        $subUnits = [
            [
                'name' => 'Box (12 pcs)',
                'short_name' => 'box12',
                'base_unit_id' => $ids['pc'] ?? null,
                'operator' => '*',
                'value' => 12,
            ],
            [
                'name' => 'Carton (24 pcs)',
                'short_name' => 'ctn24',
                'base_unit_id' => $ids['pc'] ?? null,
                'operator' => '*',
                'value' => 24,
            ],
            [
                'name' => 'Gram',
                'short_name' => 'g',
                'base_unit_id' => $ids['kg'] ?? null,
                'operator' => '/',
                'value' => 1000,
            ],
            [
                'name' => 'Milliliter',
                'short_name' => 'ml',
                'base_unit_id' => $ids['l'] ?? null,
                'operator' => '/',
                'value' => 1000,
            ],
            [
                'name' => 'Centimeter',
                'short_name' => 'cm',
                'base_unit_id' => $ids['m'] ?? null,
                'operator' => '/',
                'value' => 100,
            ],
        ];

        foreach ($subUnits as $unit) {
            if ($unit['base_unit_id'] === null) {
                continue;
            }

            DB::table('units')->updateOrInsert(
                ['short_name' => $unit['short_name']],
                [
                    'name' => $unit['name'],
                    'base_unit_id' => $unit['base_unit_id'],
                    'operator' => $unit['operator'],
                    'value' => $unit['value'],
                    'updated_at' => $now,
                    'created_at' => DB::raw('COALESCE(created_at, VALUES(created_at))'),
                ]
            );
        }
    }
}