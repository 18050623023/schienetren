<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
        User::firstOrCreate([
            'name' => 'Super Administrator',
            'email' => 'admin@admin.com',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
            'role' => 'super_admin',
        ]);

        // create a client user
        User::firstOrCreate([
            'name' => 'Tenant Admin',
            'email' => 'admin@tenant.com',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
            'role' => 'client',
        ]);

        $this->call([
            RolesAndPermissionsSeeder::class,
        ]);

        // Setup master features
        \App\Models\Feature::firstOrCreate(['code' => 'max_user'], ['name' => 'Maksimal Pengguna', 'type' => 'limit']);
        \App\Models\Feature::firstOrCreate(['code' => 'max_branch'], ['name' => 'Maksimal Cabang', 'type' => 'limit']);
        \App\Models\Feature::firstOrCreate(['code' => 'wa_gateway'], ['name' => 'Integrasi WhatsApp', 'type' => 'boolean']);
    }
}
