<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use App\Models\Permission;
use Filament\Facades\Filament;
use Filament\Panel;


use function Laravel\Prompts\select;

class SyncFilamentPermissions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:sync-filament-permissions
                        {--panel= : Nama folder panel Filament (misalnya Admin, Tenant)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize Spatie permissions based on Filament Resources. Customize by HaRa.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Ambil nilai dari opsi --panel
        $panelName = $this->option('panel') ?: Select(
            label: 'Which panel do you want to generate permissions/policies for?',
            options: collect(Filament::getPanels())->keys()->toArray()
        );

        // Ambil Panel
        $panel = Filament::getPanel($panelName);

        // Ambil Guard
        $guard = $panel->getAuthGuard();

        // Ambil semua resources dari panel
        $resources = $panel->getResources();

        // Ambil konfigurasi daftar aksi yang akan di pakai untuk membuat permission
        $actions = config('custom.actions_permissions');

        $count = 0;

        $this->info('Starting permission synchronization...');

        var_dump($resources);
        // Looping resources untuk membuat permission
        foreach ($resources as $resource) {

            // Ambil class name
            $className = explode('\\' , $resource)[5];

            // Memastikan itu adalah kelas Resource
            if (class_exists($resource) && str_ends_with($resource, 'Resource')) {

                // Membersihkan nama class
                $baseName = strtolower(str_replace('Resource', '', $className));

                foreach ($actions as $action) {

                    $permissionName = "{$action}_{$baseName}";

                    // Mencari atau membuat permission
                    // Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
                    $this->line(" - Permission created: {$permissionName}");
                    $count++;
                }
            }
            else {
                $this->line(" - Skipping Class File: {$resource}");
            }
        }

        $this->info("Synchronization complete. Total {$count} permissions processed.");
        return self::SUCCESS;
    }

    protected function getResources(Panel $panel)
    {
        return collect($panel->getResources());
    }
}
