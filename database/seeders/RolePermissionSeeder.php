<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            'admin' => Permission::pluck('name')->toArray(),
            'waiter' => [
                'view_orders',
                'create_orders',
                'update_orders',
            ],

            'kitchen' => [
                'view_orders',
                'manage_kitchen',
            ],

            'cashier' => [
                'view_orders',
                'manage_payments',
            ],
        ];
        foreach($roles as $role_name => $permissions){
            $role = Role::where('name', $role_name)->firstOrCreate([
                'name' => $role_name
            ]);
             foreach ($permissions as $permissionName) {

                $permission = Permission::where(
                    'name', $permissionName
                )->firstOrFail();

                RolePermission::firstOrCreate([
                    'role_id' => $role->id,
                    'permission_id' => $permission->id,
                ]);
            }
        }
    }
}
