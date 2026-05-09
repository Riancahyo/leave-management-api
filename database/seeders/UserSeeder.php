<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\LeaveQuota;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        // Employee
        $employee = User::create([
            'name' => 'Employee One',
            'email' => 'employee@example.com',
            'password' => bcrypt('password'),
            'role' => 'employee',
        ]);

        // Quota cuti employee
        LeaveQuota::create([
            'user_id' => $employee->id,
            'year' => now()->year,
            'total_quota' => 12,
            'used_quota' => 0,
        ]);
    }
}
