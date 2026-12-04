<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $permissions = [
           'view_dashboard',
            'manage_users',
            'manage_roles',
            'manage_permissions',
            'manage_categories',
            'manage_menu',
            'manage_tables',
            'view_orders',
            'create_orders',
            'update_orders',
            'cancel_orders',
            'manage_kitchen',
            'manage_payments',
            'view_reports',
            'view_audit_logs',
        ];
        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
            ]);
        }
    }
}
