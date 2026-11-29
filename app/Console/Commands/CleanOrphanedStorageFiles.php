<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Finder\Finder;

class CleanOrphanedStorageFiles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'storage:clean-orphans {--dry-run : Only show files to be deleted} {--tenant= : ID Tenant tertentu}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean orphaned files from storage by checking models using HasDeletableFiles trait';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting Garbage Collection...');
        $dryRun = (bool) $this->option('dry-run');
        $targetTenant = $this->option('tenant');

        $models = $this->getModelsWithHasDeletableFilesTrait();

        if (empty($models)) {
            $this->info('No models found using HasDeletableFiles trait.');
            return self::SUCCESS;
        }

        [$centralModels, $tenantModels] = $this->partitionModels($models);

        $hasFailures = false;

        if (! $targetTenant && ! empty($centralModels)) {
            foreach ($centralModels as $modelClass) {
                $this->cleanModel($modelClass, $dryRun);
            }
        }

        if (! empty($tenantModels)) {
            if (function_exists('tenancy') && tenancy()->initialized) {
                foreach ($tenantModels as $modelClass) {
                    $this->cleanModel($modelClass, $dryRun);
                }
            } else {
                $query = Tenant::query();
                if ($targetTenant) {
                    $query->where('id', $targetTenant);
                }

                $tenants = $query->get();

                if ($tenants->isEmpty()) {
                    $this->warn('No tenants found.');
                }

                foreach ($tenants as $tenant) {
                    $this->info("Processing Tenant: {$tenant->id}");
                    try {
                        $tenant->run(function () use ($tenantModels, $dryRun) {
                            foreach ($tenantModels as $modelClass) {
                                $this->cleanModel($modelClass, $dryRun);
                            }
                        });
                    } catch (\Throwable $e) {
                        $hasFailures = true;
                        $this->error("Failed processing tenant {$tenant->id}: {$e->getMessage()}");
                    }
                }
            }
        }

        $this->info('Garbage Collection completed!');

        return $hasFailures ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Partition models into [centralModels, tenantModels].
     *
     * @param  array<int, class-string>  $models
     * @return array{0: array<int, class-string>, 1: array<int, class-string>}
     */
    public function partitionModels(array $models): array
    {
        $central = [];
        $tenant = [];

        foreach ($models as $modelClass) {
            if (str_starts_with($modelClass, 'App\\Models\\Tenant\\')) {
                $tenant[] = $modelClass;
            } else {
                $central[] = $modelClass;
            }
        }

        return [$central, $tenant];
    }

    /**
     * Flatten string or array file path column values into normalized relative storage paths.
     *
     * @return array<int, string>
     */
    public function extractFilePaths(mixed $value): array
    {
        if (is_string($value)) {
            $trimmed = ltrim(trim($value), '/');
            return $trimmed !== '' ? [$trimmed] : [];
        }

        if (is_array($value)) {
            $paths = [];
            foreach ($value as $item) {
                foreach ($this->extractFilePaths($item) as $path) {
                    $paths[] = $path;
                }
            }
            return $paths;
        }

        return [];
    }

    protected function cleanModel(string $modelClass, bool $dryRun): void
    {
        $this->info("Processing Model: {$modelClass}");
        $model = new $modelClass();

        $directories = $model->getDeletableFileDirectories();
        $columns = $model->getDeletableFileColumns();
        $disk = $model->getDeletableFileDisk();

        if (empty($directories) || empty($columns)) {
            $this->warn("Skipping {$modelClass} due to empty directories or columns.");
            return;
        }

        $query = in_array(SoftDeletes::class, class_uses_recursive($modelClass), true)
            ? $modelClass::withTrashed()
            : $modelClass::query();

        $validPaths = [];
        $query->chunk(500, function ($records) use (&$validPaths, $columns) {
            foreach ($records as $record) {
                foreach ($columns as $col) {
                    foreach ($this->extractFilePaths($record->{$col}) as $path) {
                        $validPaths[$path] = true;
                    }
                }
            }
        });

        foreach ($directories as $directory) {
            if (! Storage::disk($disk)->exists($directory)) {
                $this->warn("Directory {$directory} does not exist on disk {$disk}.");
                continue;
            }

            $allFiles = Storage::disk($disk)->allFiles($directory);

            $orphanedCount = 0;
            foreach ($allFiles as $file) {
                $normalizedFile = ltrim($file, '/');
                if (! isset($validPaths[$normalizedFile])) {
                    $orphanedCount++;
                    if ($dryRun) {
                        $this->warn("[DRY-RUN] Would delete: {$file}");
                    } else {
                        Storage::disk($disk)->delete($file);
                        $this->line("Deleted: {$file}");
                    }
                }
            }

            $this->info("Found {$orphanedCount} orphaned files in {$directory}.");
        }
    }

    /**
     * Get all models that use the HasDeletableFiles trait.
     */
    public function getModelsWithHasDeletableFilesTrait(): array
    {
        $modelsPath = app_path('Models');
        $models = [];

        $finder = new Finder();
        $finder->files()->name('*.php')->in($modelsPath);

        foreach ($finder as $file) {
            $class = 'App\\Models\\' . str_replace(['/', '\\'], '\\', $file->getRelativePathname());
            $class = str_replace('.php', '', $class);

            if (class_exists($class)) {
                $traits = class_uses_recursive($class);
                if (in_array(\App\Traits\HasDeletableFiles::class, $traits, true)) {
                    $models[] = $class;
                }
            }
        }

        return $models;
    }
}
