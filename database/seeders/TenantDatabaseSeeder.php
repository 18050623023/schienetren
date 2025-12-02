<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

use App\Models\Tenant\User;

class TenantDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */


    public function run(): void
    {

         // Reset cached roles and permissions
        // app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // // Create permissions for different modules
        // $permissions = [
        //     // Permission management
        //     'view permissions',
        //     'create permissions',
        //     'edit permissions',
        //     'delete permissions',

        //     // Role management
        //     'view roles',
        //     'create roles',
        //     'edit roles',
        //     'delete roles',
        //     'update roles',

        //     // User management
        //     'view users',
        //     'create users',
        //     'edit users',
        //     'delete users',

        //     // Branch management
        //     'view branches',
        //     'create branches',
        //     'edit branches',
        //     'delete branches',
        // ];

        // foreach ($permissions as $permission) {
        //     Permission::create(['name' => $permission]);
        // }

        // // Create roles and assign permissions

        // // Super Admin - full access to SaaS platform
        // $superAdmin = Role::create(['name' => 'Owner']);
        // $superAdmin->givePermissionTo(Permission::all());


        // $owner = User::firstOrCreate([
        //     'name' => 'Owner Tenant',
        //     'email' => 'admin@tenant.com',
        //     'password' => bcrypt('password'),
        //     'email_verified_at' => now(),
        // ]);

        // $owner->assignRole('Owner');

        $superAdmin = Role::create(['name' => 'owner', 'guard_name' => 'tenant']);

        $owner = User::firstOrCreate([
            'name' => 'Owner Tenant',
            'email' => 'admin@tenant.com',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
        ]);

        $owner->assignRole('owner');
    }
}
