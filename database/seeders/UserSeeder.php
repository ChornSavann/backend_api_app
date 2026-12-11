<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $superAdminId = Role::where('name', 'Super Admin')->value('id') ?? 1;
        $adminId      = Role::where('name', 'Admin')->value('id') ?? 2;
        $cashierId    = Role::where('name', 'Cashier')->value('id') ?? 3;

        $users = [
            [
                'name'     => 'Super Admin',
                'email'    => 'superadmin@pos.test',
                'image'    => null,
                'phone'    => '012000001',
                'role_id'  => $superAdminId,
                'password' => Hash::make('password123'),
            ],
            [
                'name'     => 'Admin User',
                'email'    => 'admin@pos.test',
                'image'    => null,
                'phone'    => '012345678',
                'role_id'  => $adminId,
                'password' => Hash::make('password123'),
            ],
            [
                'name'     => 'Cashier Test',
                'email'    => 'cashier@pos.test',
                'image'    => null,
                'phone'    => '098765432',
                'role_id'  => $cashierId,
                'password' => Hash::make('password123'),
            ],
        ];

        foreach ($users as $userData) {
            User::firstOrCreate(
                ['email' => $userData['email']],
                $userData
            );
        }
    }
}