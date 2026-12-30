<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Dashboard
            ['dashboard.view', 'View Dashboard', 'dashboard'],
            // Branches
            ['branches.manage', 'Manage Branches', 'branches'],
            // Users & Roles
            ['users.manage', 'Manage Users & Permissions', 'users'],
            // Vehicles
            ['vehicles.view', 'View Vehicles', 'vehicles'],
            ['vehicles.manage', 'Create/Edit/Delete Vehicles', 'vehicles'],
            ['vehicles.transfer', 'Transfer Vehicles Between Branches', 'vehicles'],
            ['pricing.manage', 'Manage Pricing & Seasonal Rates', 'pricing'],
            // Customers
            ['customers.view', 'View Customers', 'customers'],
            ['customers.manage', 'Create/Edit Customers', 'customers'],
            ['customers.verify', 'Verify Documents & Restrict Customers', 'customers'],
            // Bookings
            ['bookings.view', 'View Bookings', 'bookings'],
            ['bookings.create', 'Create Bookings', 'bookings'],
            ['bookings.manage', 'Confirm/Edit/Extend Bookings', 'bookings'],
            ['bookings.cancel', 'Approve Cancellations', 'bookings'],
            // Operations
            ['agreements.manage', 'Generate & Manage Rental Agreements', 'agreements'],
            ['handovers.manage', 'Process Vehicle Handovers', 'handovers'],
            ['returns.manage', 'Process Vehicle Returns', 'returns'],
            // Financials
            ['payments.view', 'View Payments', 'payments'],
            ['payments.record', 'Record Payments', 'payments'],
            ['payments.reverse', 'Reverse Payments', 'payments'],
            ['invoices.manage', 'Manage Invoices', 'invoices'],
            ['deposits.manage', 'Manage Security Deposits', 'deposits'],
            ['refunds.request', 'Request Refunds', 'refunds'],
            ['refunds.approve', 'Approve & Process Refunds', 'refunds'],
            // Drivers
            ['drivers.view', 'View Drivers', 'drivers'],
            ['drivers.manage', 'Manage Drivers & Assignments', 'drivers'],
            ['driver.portal', 'Access Driver Trip Portal', 'drivers'],
            // Maintenance
            ['maintenance.view', 'View Maintenance', 'maintenance'],
            ['maintenance.manage', 'Manage Maintenance & Suppliers', 'maintenance'],
            // Expenses
            ['expenses.view', 'View Expenses', 'expenses'],
            ['expenses.create', 'Record Expenses', 'expenses'],
            ['expenses.approve', 'Approve Expenses', 'expenses'],
            // Reports
            ['reports.operational', 'View Operational Reports', 'reports'],
            ['reports.financial', 'View Financial Reports', 'reports'],
            // Engagement
            ['support.manage', 'Manage Reviews & Support Tickets', 'support'],
            // System
            ['settings.manage', 'Manage Company Settings', 'settings'],
            ['audit.view', 'View Audit Logs', 'audit'],
            ['backups.manage', 'Manage Database Backups', 'backups'],
        ];

        $permIds = [];
        foreach ($permissions as [$slug, $name, $module]) {
            $perm = Permission::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'module' => $module]
            );
            $permIds[$slug] = $perm->id;
        }

        $roles = [
            'super_admin' => [
                'name' => 'Super Administrator',
                'description' => 'Full unrestricted system access across all branches and settings.',
                'permissions' => array_keys($permIds),
            ],
            'manager' => [
                'name' => 'Administrator / Manager',
                'description' => 'Manage fleet, customers, reservations, pricing, maintenance, approvals, and operational reports.',
                'permissions' => [
                    'dashboard.view', 'vehicles.view', 'vehicles.manage', 'vehicles.transfer', 'pricing.manage',
                    'customers.view', 'customers.manage', 'customers.verify',
                    'bookings.view', 'bookings.create', 'bookings.manage', 'bookings.cancel',
                    'agreements.manage', 'handovers.manage', 'returns.manage',
                    'payments.view', 'payments.record', 'invoices.manage', 'deposits.manage', 'refunds.request', 'refunds.approve',
                    'drivers.view', 'drivers.manage', 'maintenance.view', 'maintenance.manage',
                    'expenses.view', 'expenses.create', 'expenses.approve',
                    'reports.operational', 'reports.financial', 'support.manage',
                ],
            ],
            'rental_officer' => [
                'name' => 'Rental Officer',
                'description' => 'Register customers, create bookings, process handovers/returns, agreements, and record counter payments.',
                'permissions' => [
                    'dashboard.view', 'vehicles.view',
                    'customers.view', 'customers.manage', 'customers.verify',
                    'bookings.view', 'bookings.create', 'bookings.manage',
                    'agreements.manage', 'handovers.manage', 'returns.manage',
                    'payments.view', 'payments.record', 'invoices.manage', 'deposits.manage', 'refunds.request',
                    'drivers.view', 'maintenance.view', 'support.manage',
                ],
            ],
            'accountant' => [
                'name' => 'Accountant / Cashier',
                'description' => 'Record payments, invoices, deposits, refunds, expenses, and view financial reports.',
                'permissions' => [
                    'dashboard.view', 'bookings.view', 'customers.view', 'vehicles.view',
                    'payments.view', 'payments.record', 'payments.reverse',
                    'invoices.manage', 'deposits.manage', 'refunds.request', 'refunds.approve',
                    'expenses.view', 'expenses.create', 'expenses.approve',
                    'reports.financial', 'reports.operational',
                ],
            ],
            'driver' => [
                'name' => 'Driver',
                'description' => 'View assigned trips, schedules, update trip status, record mileage and trip expenses.',
                'permissions' => ['driver.portal'],
            ],
            'customer' => [
                'name' => 'Customer',
                'description' => 'Browse fleet, make online reservations, upload documents, manage own bookings and invoices.',
                'permissions' => [],
            ],
        ];

        foreach ($roles as $slug => $data) {
            $role = Role::updateOrCreate(
                ['slug' => $slug],
                ['name' => $data['name'], 'description' => $data['description'], 'is_system' => true]
            );
            $syncIds = array_values(array_intersect_key($permIds, array_flip($data['permissions'])));
            $role->permissions()->sync($syncIds);
        }
    }
}
