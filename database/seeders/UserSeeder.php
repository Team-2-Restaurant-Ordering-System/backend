<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
              [
                'name' => 'Administrator',
                'email' => 'admin@ros.com',
                'role' => 'admin',
              ],
               [
                'name' => 'Waiter',
                'email' => 'waiter@ros.com',
                'role' => 'waiter',
            ],
            [
                'name' => 'Kitchen',
                'email' => 'kitchen@ros.com',
                'role' => 'kitchen',
            ],
            [
                'name' => 'Cashier',
                'email' => 'cashier@ros.com',
                'role' => 'cashier',
            ],
        ];
        foreach ($users as $user) {

            $role = Role::where('name', $user['role'])
                ->firstOrFail();

            User::firstOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => Hash::make('Test@12345'),
                    'role_id' => $role->id,
                ]
            );
        }

    }
}
