<?php

namespace App\Jobs;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Cache\DatabaseStore;
use Illuminate\Cache\FileStore;
use Illuminate\Cache\TaggableStore;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Stancl\Tenancy\Contracts\Tenant as TenantContract;
use Stancl\Tenancy\Middleware\ScopeSessions;

class CleanupDeletedTenant implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public string $tenantId;

    public function __construct(TenantContract|string $tenant)
    {
        $this->tenantId = $tenant instanceof TenantContract
            ? (string) $tenant->getTenantKey()
            : $tenant;
    }

    public function handle(): void
    {
        if ($this->tenantId === '') {
            return;
        }

        $this->cleanupSessions();
        $this->cleanupStorage();
        $this->cleanupCache();
    }

    protected function cleanupSessions(): void
    {
        try {
            $driver = (string) config('session.driver', 'file');
            $tenantIdKey = ScopeSessions::$tenantIdKey;
            $encrypted = (bool) config('session.encrypt', false);

            if ($driver === 'database') {
                $connection = config('session.connection') ?: config('tenancy.database.central_connection', 'mysql');
                $table = (string) config('session.table', 'sessions');

                if (! Schema::connection($connection)->hasTable($table)) {
                    return;
                }

                $idsToDelete = [];

                foreach (DB::connection($connection)->table($table)->select(['id', 'payload'])->cursor() as $row) {
                    $raw = base64_decode((string) $row->payload, true);
                    if ($raw === false) {
                        continue;
                    }

                    if ($this->payloadBelongsToTenant($raw, $tenantIdKey, $encrypted)) {
                        $idsToDelete[] = $row->id;

                        if (count($idsToDelete) >= 200) {
                            DB::connection($connection)->table($table)->whereIn('id', $idsToDelete)->delete();
                            $idsToDelete = [];
                        }
                    }
                }

                if ($idsToDelete !== []) {
                    DB::connection($connection)->table($table)->whereIn('id', $idsToDelete)->delete();
                }

                return;
            }

            if ($driver === 'file') {
                $sessionDir = (string) config('session.files', storage_path('framework/sessions'));
                if (! File::isDirectory($sessionDir)) {
                    return;
                }

                foreach (File::files($sessionDir) as $file) {
                    $raw = @file_get_contents($file->getPathname());
                    if ($raw === false) {
                        continue;
                    }

                    if ($this->payloadBelongsToTenant($raw, $tenantIdKey, $encrypted)) {
                        @unlink($file->getPathname());
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning("CleanupDeletedTenant: gagal membersihkan session untuk tenant {$this->tenantId}: {$e->getMessage()}");
        }
    }

    protected function payloadBelongsToTenant(string $raw, string $tenantIdKey, bool $encrypted): bool
    {
        try {
            if ($encrypted) {
                $raw = Crypt::decryptString($raw);
            }

            $data = @unserialize($raw, ['allowed_classes' => false]);
            if (! is_array($data) || ! array_key_exists($tenantIdKey, $data)) {
                return false;
            }

            $sessionTenantId = $data[$tenantIdKey];

            return $sessionTenantId !== null && (string) $sessionTenantId === $this->tenantId;
        } catch (\Throwable) {
            return false;
        }
    }

    protected function cleanupStorage(): void
    {
        try {
            if (preg_match('/[\/\\\\]|\.\./', $this->tenantId) === 1) {
                Log::warning("CleanupDeletedTenant: tenant ID tidak valid untuk penghapusan storage: {$this->tenantId}");

                return;
            }

            $suffixBase = (string) config('tenancy.filesystem.suffix_base', 'tenant_');
            $baseStorage = realpath(base_path('storage'));
            $targetPath = $baseStorage ? realpath($baseStorage . DIRECTORY_SEPARATOR . $suffixBase . $this->tenantId) : false;

            if ($baseStorage === false || $targetPath === false) {
                return;
            }

            // Pastikan target berada tepat di bawah direktori storage/ (cegah path traversal)
            $expectedPrefix = rtrim($baseStorage, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            if (! str_starts_with($targetPath, $expectedPrefix) || $targetPath === $baseStorage) {
                return;
            }

            if (File::isDirectory($targetPath)) {
                File::deleteDirectory($targetPath);
            }
        } catch (\Throwable $e) {
            Log::warning("CleanupDeletedTenant: gagal menghapus direktori storage untuk tenant {$this->tenantId}: {$e->getMessage()}");
        }
    }

    protected function cleanupCache(): void
    {
        try {
            Tenant::flushFeatureCache();
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $repository = Cache::store();
            $store = $repository->getStore();
            $tenantPrefix = "tenant_{$this->tenantId}_";

            if ($store instanceof TaggableStore) {
                $tag = (string) config('tenancy.cache.tag_base', 'tenant') . $this->tenantId;
                $store->tags([$tag])->flush();
            }

            if ($store instanceof DatabaseStore) {
                $connection = config('cache.stores.' . config('cache.default') . '.connection')
                    ?: config('tenancy.database.central_connection', 'mysql');
                $table = (string) config('cache.stores.' . config('cache.default') . '.table', 'cache');
                $lockTable = (string) (config('cache.stores.' . config('cache.default') . '.lock_table') ?: 'cache_locks');

                $prefixes = array_unique(array_filter([
                    $tenantPrefix,
                    $store->getPrefix() . $tenantPrefix,
                ]));

                if (Schema::connection($connection)->hasTable($table)) {
                    foreach ($prefixes as $prefix) {
                        $like = addcslashes($prefix, '\\%_') . '%';
                        DB::connection($connection)->table($table)->where('key', 'like', $like)->delete();
                    }
                }

                if ($lockTable && Schema::connection($connection)->hasTable($lockTable)) {
                    foreach ($prefixes as $prefix) {
                        $like = addcslashes($prefix, '\\%_') . '%';
                        DB::connection($connection)->table($lockTable)->where('key', 'like', $like)->delete();
                    }
                }
            }

            if ($store instanceof FileStore) {
                // ponytail: FileStore menamai file berdasarkan sha1($key) tanpa indeks prefix;
                // kita hapus key tenant yang diketahui tanpa flush cache central. Beralih ke database/redis cache untuk eviction penuh per prefix/tag.
                $permissionKey = (string) config('permission.cache.key', 'spatie.permission.cache');
                $repository->forget($tenantPrefix . $permissionKey);
                $repository->forget($permissionKey);
            }
        } catch (\Throwable $e) {
            Log::warning("CleanupDeletedTenant: gagal membersihkan cache untuk tenant {$this->tenantId}: {$e->getMessage()}");
        }
    }
}
