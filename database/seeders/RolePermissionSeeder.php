<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create roles jika belum ada
        $kepalaSekolahRole = Role::firstOrCreate([
            'name' => 'kepala_sekolah',
            'guard_name' => 'web'
        ]);
        
        $adminRole = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web'
        ]);

        $this->command->info('✅ Roles created/updated:');
        $this->command->info('   - kepala_sekolah');
        $this->command->info('   - admin');

        // Assign permissions ke admin role
        $adminPermissions = Permission::whereIn('name', [
            'view_any_document',
            'view_document',
            'create_document',
            'update_document',
            'delete_document',
        ])->get();
        
        if ($adminPermissions->isNotEmpty()) {
            $adminRole->syncPermissions($adminPermissions);
            $this->command->info('✅ Permissions assigned to admin role!');
            $this->command->info('   📋 Admin dapat: view, create, update, delete document');
        }

        // Assign ALL permissions ke kepala_sekolah role
        $allPermissions = Permission::all();
        
        if ($allPermissions->isNotEmpty()) {
            $kepalaSekolahRole->syncPermissions($allPermissions);
            $this->command->info('✅ All permissions assigned to kepala_sekolah role!');
            $this->command->info('   👑 Kepala Sekolah memiliki ' . $allPermissions->count() . ' permissions');
        } else {
            $this->command->warn('⚠️  No permissions found! Run: php artisan shield:generate --all');
        }
    }
}
