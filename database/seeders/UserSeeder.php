<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Pastikan role sudah ada
        $kepalaSekolahRole = Role::firstOrCreate(['name' => 'kepala_sekolah', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        // User 1: Kepala Sekolah - IT & Technology (Bidang 1)
        $user1 = User::create([
            'name' => 'Kepala Sekolah',
            'email' => 'kepsek@example.com',
            'password' => Hash::make('password'),
            'bidang_id' => 1, // IT & Technology (tidak diubah)
            'email_verified_at' => now(),
        ]);
        $user1->assignRole('kepala_sekolah');

        // User 2: Admin Finance - Finance & Accounting (Bidang 2)
        $user2 = User::create([
            'name' => 'Admin Finance',
            'email' => 'finance@example.com',
            'password' => Hash::make('password'),
            'bidang_id' => 2, // Finance & Accounting
            'email_verified_at' => now(),
        ]);
        $user2->assignRole('admin');

        // User 3: Admin HR - Human Resources (Bidang 3)
        $user3 = User::create([
            'name' => 'Admin HR',
            'email' => 'hr@example.com',
            'password' => Hash::make('password'),
            'bidang_id' => 3, // Human Resources
            'email_verified_at' => now(),
        ]);
        $user3->assignRole('admin');

        $this->command->info('✅ 3 Users created successfully!');
        $this->command->info('📧 kepsek@example.com (Kepala Sekolah - IT)');
        $this->command->info('📧 finance@example.com (Admin - Finance)');
        $this->command->info('📧 hr@example.com (Admin - HR)');
        $this->command->info('🔑 Password untuk semua: password');
    }
}
