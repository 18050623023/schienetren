<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Tenant\User;

class TenantDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::firstOrCreate([
            'name' => 'Owner Tenant',
            'email' => 'admin@tenant.com',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
        ]);
    }
}
