<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        DB::table('modules')->upsert([
            // 1. System & Access Control
            [
                'name'          => 'User Management',
                'short_name'    => 'UM',
                'group_name'    => 'System & Access Control',
                'group_order'   => 1,
                'description'   => 'Create and manage admin, sub-admins, users, and access roles.',
                'icon'          => 'bi bi-people',
                'dashboard_url' => 'um/dashboard',
                'status'        => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],

            // 2. Construction & Operations
            [
                'name'          => 'Project Setup',
                'short_name'    => 'PS',
                'group_name'    => 'Construction & Operations',
                'group_order'   => 1,
                'description'   => 'Manage construction projects, clients, owners, site timelines, and client receipts.',
                'icon'          => 'bi bi-buildings',
                'dashboard_url' => 'ps/dashboard',
                'status'        => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'name'          => 'Asset Management',
                'short_name'    => 'AM',
                'group_name'    => 'Construction & Operations',
                'group_order'   => 2,
                'description'   => 'Manage machines, tools, asset assignments, vendors, purchases, repairs, and audit logs.',
                'icon'          => 'bi bi-tools',
                'dashboard_url' => 'am/dashboard',
                'status'        => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'name'          => 'Attendance',
                'short_name'    => 'AT',
                'group_name'    => 'Construction & Operations',
                'group_order'   => 3,
                'description'   => 'Track daily attendance of workers, masons, and staff, and generate attendance reports.',
                'icon'          => 'bi bi-calendar-check',
                'dashboard_url' => 'at/dashboard',
                'status'        => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'name'          => 'Vehicle Management',
                'short_name'    => 'VH',
                'group_name'    => 'Construction & Operations',
                'group_order'   => 4,
                'description'   => 'Manage company and rented vehicles, meter readings (km/hrs), fuel logs, maintenance, and renewals.',
                'icon'          => 'bi bi-truck',
                'dashboard_url' => 'vh/dashboard',
                'status'        => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],

            // 3. Finance & Accounts
            [
                'name'          => 'Bank Accounts',
                'short_name'    => 'BA',
                'group_name'    => 'Finance & Accounts',
                'group_order'   => 1,
                'description'   => 'Configure and manage company bank accounts, IFSC details, ledgers, and balances.',
                'icon'          => 'bi bi-bank',
                'dashboard_url' => 'ba/dashboard',
                'status'        => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'name'          => 'Petty Cash',
                'short_name'    => 'PC',
                'group_name'    => 'Finance & Accounts',
                'group_order'   => 2,
                'description'   => 'Manage daily site expenses, labour advances, and miscellaneous cash transactions.',
                'icon'          => 'bi bi-wallet2',
                'dashboard_url' => 'pc/dashboard',
                'status'        => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'name'          => 'Payroll',
                'short_name'    => 'PR',
                'group_name'    => 'Finance & Accounts',
                'group_order'   => 3,
                'description'   => 'Calculate wages from attendance day units, adjust advances, and settle payouts.',
                'icon'          => 'bi bi-cash-stack',
                'dashboard_url' => 'pr/dashboard',
                'status'        => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
        ], ['short_name'], [
            'name',
            'group_name',
            'group_order',
            'description',
            'icon',
            'dashboard_url',
            'status',
            'updated_at',
        ]);
    }
}
