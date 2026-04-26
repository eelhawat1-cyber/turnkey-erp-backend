<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesPermissionsSeeder extends Seeder
{
    private array $permissions = [
        // Purchase Orders
        'view_po', 'create_po', 'edit_po', 'delete_po', 'submit_po', 'approve_po',
        // Material Requests
        'view_mr', 'create_mr', 'edit_mr', 'approve_mr',
        // GRN
        'view_grn', 'create_grn', 'confirm_grn',
        // Inventory
        'view_inventory', 'manage_inventory', 'adjust_stock',
        // Projects
        'view_projects', 'create_project', 'edit_project', 'delete_project',
        'view_site_reports', 'create_site_report',
        // Vendors
        'view_vendors', 'create_vendor', 'edit_vendor',
        // Users & Settings
        'view_users', 'create_user', 'edit_user', 'manage_roles',
        // Reports
        'view_reports', 'export_reports',
    ];

    private array $roles = [
        'super_admin'       => ['*'],           // wildcard — all permissions
        'procurement_manager' => [
            'view_po', 'create_po', 'edit_po', 'delete_po', 'submit_po', 'approve_po',
            'view_mr', 'create_mr', 'edit_mr', 'approve_mr',
            'view_grn', 'create_grn', 'confirm_grn',
            'view_vendors', 'create_vendor', 'edit_vendor',
            'view_reports',
        ],
        'procurement_officer' => [
            'view_po', 'create_po', 'edit_po', 'submit_po',
            'view_mr', 'create_mr', 'edit_mr',
            'view_grn', 'create_grn',
            'view_vendors',
        ],
        'warehouse_manager' => [
            'view_inventory', 'manage_inventory', 'adjust_stock',
            'view_grn', 'confirm_grn',
            'view_mr',
        ],
        'project_manager' => [
            'view_projects', 'create_project', 'edit_project',
            'view_site_reports', 'create_site_report',
            'view_mr', 'create_mr',
            'view_po',
            'view_reports',
        ],
        'site_engineer' => [
            'view_projects',
            'view_site_reports', 'create_site_report',
            'view_mr', 'create_mr',
        ],
        'finance_manager' => [
            'view_po', 'approve_po',
            'view_reports', 'export_reports',
        ],
        'viewer' => [
            'view_po', 'view_mr', 'view_grn',
            'view_inventory', 'view_projects',
            'view_vendors', 'view_reports',
        ],
    ];

    public function run(): void
    {
        // Create all permissions
        foreach ($this->permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'sanctum']);
        }

        // Create roles and assign permissions
        foreach ($this->roles as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'sanctum']);

            if ($perms === ['*']) {
                // super_admin: sync ALL permissions
                $role->syncPermissions(Permission::all());
            } else {
                $role->syncPermissions($perms);
            }
        }

        $this->command->info('Roles & permissions seeded successfully.');
    }
}
