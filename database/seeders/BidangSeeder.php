<?php

namespace Database\Seeders;

use App\Models\Bidang;
use Illuminate\Database\Seeder;

class BidangSeeder extends Seeder
{
    public function run(): void
    {
        Bidang::create([
            'name' => 'IT & Technology',
            'description' => 'Bidang Teknologi Informasi dan Komunikasi'
        ]);

        Bidang::create([
            'name' => 'Finance & Accounting',
            'description' => 'Bidang Keuangan dan Akuntansi'
        ]);

        Bidang::create([
            'name' => 'Human Resources',
            'description' => 'Bidang Sumber Daya Manusia'
        ]);

        $this->command->info('✅ 3 Bidang created successfully!');
        $this->command->info('   💻 IT & Technology');
        $this->command->info('   💰 Finance & Accounting');
        $this->command->info('   👥 Human Resources');
    }
}

