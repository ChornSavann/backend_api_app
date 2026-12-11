<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;


use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            BrandSeeder::class,
            CategorySeeder::class,
            UnitSeeder::class,
            SupplierSeeder::class,
            StoreSeeder::class,
            TableSeeder::class,
            ProductSeeder::class,
        ]);

        $defaultRoleId = Role::where('name', 'Cashier')->value('id')
            ?? Role::where('name', 'Admin')->value('id')
            ?? 2;

        User::firstOrCreate(
            ['email' => 'Chornsavann@gmail.com'],
            [
                'name'     => 'Savann Chorn',
                'image'    => null,
                'phone'    => '010998877',
                'role_id'  => $defaultRoleId,
                'password' => Hash::make('password123'),
            ]
        );
    }
}