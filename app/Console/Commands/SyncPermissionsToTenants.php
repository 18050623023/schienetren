<?php

namespace App\Console\Commands;

use ReflectionClass;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Stancl\Tenancy\Facades\Tenancy;
use Stancl\Tenancy\Database\Models\Tenant;
use Filament\Facades\Filament;

use Illuminate\Support\Facades\File;


use function Laravel\Prompts\select;

class SyncPermissionsToTenants extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync:permissions';



    protected ?string $generatorOption = null;
    protected ?string $guard = 'tenant';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Use Tenant:run to Synchronize permissions on all tenants. Customize by HaRa.';

    /**
     * Execute the console command.
     */
    public function handle()
    {


        // Ambil konfigurasi daftar aksi yang akan di pakai untuk membuat permission dan policy
        if (blank($this->generatorOption) ) {
            $this->generatorOption = Select(
                label: 'What do you want to generate?',
                options: [
                    'policies_and_permissions' => 'Policies & Permissions',
                    'policies' => 'Policies only',
                    'permissions' => 'Permissions only',
                ],
                default: 'Policies & Permissions',
            );
        }

        // Ambil Panel
        $panel = Filament::getPanel("tenant");

        // Ambil semua resources
        $resources = $panel->getResources();


        if (empty($resources)) {
            $this->error("No Resources found ");
            return;
        }

        $this->info('Starting Filament Policy or Permission Generation...');

        foreach ($resources as $resource) {
            // Ekstrak Resource Class
            $resourceClass = $this->extractResourceClass($resource);

            // Jika ekstraksi gagal, lanjutkan ke berikutnya
            if (!$resourceClass) continue;

            // Ekstrak Model
            $model = $this->extractModelFromResource($resourceClass);

            // Jika ekstraksi gagal, lanjutkan ke berikutnya
            if (!$model) continue;

            // dd($model);
            $this->proses($model);

        }

        $this->info('Permissions synced for tenant DB: ' . config('database.connections.mysql.database'));
    }

    protected function extractResourceClass(string $path): ?string
    {
        // Konversi path file menjadi Fully Qualified Class Name (FQCN)
        $relativeClass = str_replace([app_path(), '.php', '/'], ['', '', '\\'], $path);
        return "{$relativeClass}";
    }

    protected function extractModelFromResource(string $resourceClass): ?string
    {
        try {
            // Menggunakan Reflection untuk mendapatkan nilai properti $model
            $reflection = new ReflectionClass($resourceClass);
            $model = $reflection->getStaticPropertyValue('model');
            return $model;

        } catch (\Throwable $th) {
            $this->error("Could not extract model from {$resourceClass}: " . $th->getMessage());
            return null;
        }
    }

    protected function proses(string $model): void
    {
        // Ekstrak Nama Model
        $modelName = class_basename($model); // Post

         if ($this->generatorOption === 'permissions' || $this->generatorOption === 'policies_and_permissions') {

            // $this->line("DEBUG Permissions: <comment>{$modelName}</comment>");
            $this->syncPermissions( $modelName);

        }

        if ($this->generatorOption === 'policies' || $this->generatorOption === 'policies_and_permissions') {

            // $this->line("DEBUG Policies: <comment>{$this->generatorOption}</comment>");

            $this->generatePolicyFile($model, $modelName);
        }
    }

    // Generate Permissions
    protected function syncPermissions($modelName)
    {
        $permissionSlug = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $modelName)); // post

        $actions = config('custom.policies.methods');
        // $centralPermissions = Permission::on('mysql')->where('name', 'like', "%{$permissionSlug}%")->get();

        // Simpan ke tenant database
        foreach ($actions as $action) {


            $permissionName = "{$action}:{$permissionSlug}";
            if (!Permission::where('name', $permissionName)->exists()) {

                Permission::firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'tenant',
                ]);

                $role = Role::findByName('owner', 'tenant');

                $role->givePermissionTo($permissionName);

                $this->line("   - Synced Permission: {$permissionName}");

            }else {

                $this->warn("   - Permission {$permissionName} already exists. Skipping creation.");

            }
        }
    }



    // Generate Policy File
    protected function generatePolicyFile($model, $modelName) {

        $actions = config('custom.policies.methods');//['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete'];

        $modelVar = strtolower($modelName); // post

        $policyName = "{$modelName}Policy"; // PostPolicy

        $policyPath = config('custom.policies.tenant_path')."\\$policyName.php";

        // Ambil string lokasi stub
        $stubPath = base_path('stubs/filament-policy.stub');
        $multiParam = base_path('stubs/MultiParamMethod.stub');
        $singleParam = base_path('stubs/SingleParamMethod.stub');

        // Initialize $methods
        $methods = '';

        foreach ($actions as $action) {


            // Tentukan apakah aksi memerlukan instance model (seperti view, update, delete)
            $needsModelInstance = in_array($action, config('custom.policies.single_parameter_methods'));

            // Tentukan parameter fungsi
            if ($needsModelInstance) {

                $stubSingle = File::get($singleParam);

                $methods .= str_replace(
                    [
                        '{{ methodName }}',
                        '{{ permission }}',
                    ],
                    [
                        $action,
                        $action . ':' . $modelVar,
                    ],
                    $stubSingle
                );

            } else {

                $stubMulti = File::get($multiParam);

                $methods .= str_replace(
                    [
                        '{{ methodName }}',
                        '{{ permission }}',
                        '{{ model_name }}',
                        '{{ model_variable }}'
                    ],
                    [
                        $action,
                        $action . ':' . $modelVar,
                        $modelName,
                        $modelVar,
                    ],
                    $stubMulti
                );
            }
        }

        $stub = File::get($stubPath);

        // Lakukan penggantian placeholder
        $content = str_replace(
            [
                '{{ NAMESPACE }}',
                '{{ MODEL_USER }}',
                '{{ MODEL_NAMESPACE }}',
                '{{ MODEL_NAME }}',
                '{{ POLICY_METHODS }}'
            ],
            [
                'App\Policies\Tenant',
                'App\Models\Tenant\User',
                $model,
                $modelName,
                $methods,
            ],
            $stub
        );

        // Pastikan direktori Policies ada
        if (!File::isDirectory(app_path('Policies\\Tenant'))) {
            File::makeDirectory(app_path('Policies\\Tenant'), 0755, true);
        }

        if (!File::exists($policyPath)) {
            $this->info("   - Created Policy {$policyName} at: {$policyPath}");

            File::put($policyPath, $content);

            return true;
        }
        else {
            $this->warn("   - Policy {$policyName} already exists. Skipping file creation.");
            return false;
        }
        $this->info("   - Policy {$policyName} created successfully at: {$policyPath}");
    }

}
