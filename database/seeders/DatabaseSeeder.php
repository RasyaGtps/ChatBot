<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->command->info('🌱 Starting database seeding...');
        
        // Urutan penting:
        // 1. Bidang (karena User butuh bidang_id)
        // 2. User (buat users + assign role)
        // 3. RolePermission (assign permissions ke role)
        
        $this->call([
            BidangSeeder::class,
            UserSeeder::class,
            RolePermissionSeeder::class,
        ]);
        
        $this->command->info('');
        $this->command->info('🎉 Database seeding completed!');
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->command->info('');
        $this->command->info('📧 Login credentials:');
        $this->command->info('   👑 kepsek@example.com / password (Kepala Sekolah)');
        $this->command->info('   💰 finance@example.com / password (Admin Finance)');
        $this->command->info('   👥 hr@example.com / password (Admin HR)');
        $this->command->info('');
    }
}
