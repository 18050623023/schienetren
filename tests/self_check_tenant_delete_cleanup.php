<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Middleware\ScopeTenantSessions;
use App\Jobs\CleanupDeletedTenant;
use App\Models\Tenant;
use App\Models\Tenant\Permission as TenantPermission;
use App\Models\Tenant\Role as TenantRole;
use App\Providers\TenancyServiceProvider;
use App\Services\PermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Events\TenantDeleted;
use Stancl\Tenancy\Jobs\DeleteDatabase;
use Stancl\Tenancy\Middleware\ScopeSessions;

$tempTenantId = 'selfcheck_del_' . uniqid();
$otherTenantId = 'selfcheck_keep_' . uniqid();

$sessionTable = (string) config('session.table', 'sessions');
$sessionConnection = config('session.connection') ?: config('tenancy.database.central_connection', 'mysql');
$insertedSessionIds = [];
$tempStorageDir = base_path('storage' . DIRECTORY_SEPARATOR . config('tenancy.filesystem.suffix_base', 'tenant_') . $tempTenantId);
$tempFileInStorage = $tempStorageDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'dummy.txt';
$originalCacheDefault = config('cache.default');
$insertedCacheKeys = [];
$insertedLockKeys = [];

try {
    // 1. Verifikasi urutan JobPipeline di Events\TenantDeleted
    $provider = new TenancyServiceProvider($app);
    $events = $provider->events();
    $pipeline = $events[TenantDeleted::class][0] ?? null;
    assert($pipeline !== null, 'TenantDeleted pipeline harus terdaftar.');
    assert(
        $pipeline->jobs === [DeleteDatabase::class, CleanupDeletedTenant::class],
        'CleanupDeletedTenant harus berjalan tepat setelah DeleteDatabase.'
    );
    echo "[PASS] JobPipeline Events\\TenantDeleted memanggil DeleteDatabase lalu CleanupDeletedTenant.\n";

    // 2. Verifikasi pembersihan database sessions (hanya _tenant_id yang cocok)
    if (config('session.driver') === 'database' && Schema::connection($sessionConnection)->hasTable($sessionTable)) {
        $makePayload = static fn (array $data): string => base64_encode(serialize($data));
        $idTarget = 'sc_t_' . uniqid();
        $idOther = 'sc_o_' . uniqid();
        $idCentral = 'sc_c_' . uniqid();
        $insertedSessionIds = [$idTarget, $idOther, $idCentral];

        DB::connection($sessionConnection)->table($sessionTable)->insert([
            [
                'id' => $idTarget,
                'user_id' => null,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'self-check',
                'payload' => $makePayload([ScopeSessions::$tenantIdKey => $tempTenantId, 'foo' => 'bar']),
                'last_activity' => time(),
            ],
            [
                'id' => $idOther,
                'user_id' => null,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'self-check',
                'payload' => $makePayload([ScopeSessions::$tenantIdKey => $otherTenantId, 'foo' => 'keep']),
                'last_activity' => time(),
            ],
            [
                'id' => $idCentral,
                'user_id' => null,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'self-check',
                'payload' => $makePayload(['central_only' => true]),
                'last_activity' => time(),
            ],
        ]);
    }

    // 3. Verifikasi pembersihan storage tenant_{id} + proteksi path traversal
    File::ensureDirectoryExists(dirname($tempFileInStorage));
    File::put($tempFileInStorage, 'temporary tenant asset');
    assert(File::isDirectory($tempStorageDir), 'Direktori storage sementara harus terbuat.');

    // 4. Verifikasi pembersihan cache (taggable array store + database cache & cache_locks)
    config(['cache.default' => 'array']);
    Cache::forgetDriver('array');
    $tagTarget = config('tenancy.cache.tag_base', 'tenant') . $tempTenantId;
    $tagOther = config('tenancy.cache.tag_base', 'tenant') . $otherTenantId;
    Cache::tags([$tagTarget])->put('k1', 'v1', 60);
    Cache::tags([$tagOther])->put('k2', 'v2', 60);

    (new CleanupDeletedTenant($tempTenantId))->handle();

    if ($insertedSessionIds !== []) {
        $remaining = DB::connection($sessionConnection)->table($sessionTable)
            ->whereIn('id', $insertedSessionIds)
            ->pluck('id')
            ->all();
        assert(! in_array($insertedSessionIds[0], $remaining, true), 'Session milik tenant terhapus harus dihapus.');
        assert(in_array($insertedSessionIds[1], $remaining, true), 'Session milik tenant lain tidak boleh terhapus.');
        assert(in_array($insertedSessionIds[2], $remaining, true), 'Session central tidak boleh terhapus.');
        echo "[PASS] Session tenant terhapus dibersihkan tanpa mengganggu session central/tenant lain.\n";
    }

    assert(! File::isDirectory($tempStorageDir), 'Direktori storage tenant terhapus harus terhapus.');
    (new CleanupDeletedTenant('../app'))->handle();
    assert(File::isDirectory(base_path('storage/app')), 'Path traversal tidak boleh menghapus storage/app.');
    echo "[PASS] Storage tenant dibersihkan dan path traversal ditolak.\n";

    assert(Cache::tags([$tagTarget])->get('k1') === null, 'Cache bertag tenant terhapus harus di-flush.');
    assert(Cache::tags([$tagOther])->get('k2') === 'v2', 'Cache tenant lain tidak boleh ikut terhapus.');

    $dbCacheTable = (string) config('cache.stores.database.table', 'cache');
    $dbLockTable = (string) (config('cache.stores.database.lock_table') ?: 'cache_locks');
    $dbCacheConn = config('cache.stores.database.connection') ?: config('tenancy.database.central_connection', 'mysql');
    if (Schema::connection($dbCacheConn)->hasTable($dbCacheTable)) {
        config(['cache.default' => 'database']);
        Cache::forgetDriver('database');
        $kTarget = "tenant_{$tempTenantId}_perm";
        $kOther = "tenant_{$otherTenantId}_perm";
        $insertedCacheKeys = [$kTarget, $kOther];
        DB::connection($dbCacheConn)->table($dbCacheTable)->insert([
            ['key' => $kTarget, 'value' => '1', 'expiration' => time() + 60],
            ['key' => $kOther, 'value' => '1', 'expiration' => time() + 60],
        ]);

        if (Schema::connection($dbCacheConn)->hasTable($dbLockTable)) {
            $insertedLockKeys = [$kTarget, $kOther];
            DB::connection($dbCacheConn)->table($dbLockTable)->insert([
                ['key' => $kTarget, 'owner' => 'selfcheck', 'expiration' => time() + 60],
                ['key' => $kOther, 'owner' => 'selfcheck', 'expiration' => time() + 60],
            ]);
        }

        (new CleanupDeletedTenant($tempTenantId))->handle();

        assert(! DB::connection($dbCacheConn)->table($dbCacheTable)->where('key', $kTarget)->exists(), 'Database cache prefix tenant terhapus harus dihapus.');
        assert(DB::connection($dbCacheConn)->table($dbCacheTable)->where('key', $kOther)->exists(), 'Database cache tenant lain harus tetap ada.');

        if ($insertedLockKeys !== []) {
            assert(! DB::connection($dbCacheConn)->table($dbLockTable)->where('key', $kTarget)->exists(), 'cache_locks prefix tenant terhapus harus dihapus.');
            assert(DB::connection($dbCacheConn)->table($dbLockTable)->where('key', $kOther)->exists(), 'cache_locks tenant lain harus tetap ada.');
        }
    }
    echo "[PASS] Cache & cache_locks tenant dibersihkan tanpa menghapus cache tenant lain.\n";

    // 5. Verifikasi ScopeTenantSessions middleware (GET redirect, non-GET/JSON passthrough, valid session utuh)
    $existingTenant = Tenant::first();
    assert($existingTenant !== null, 'Minimal satu tenant diperlukan untuk uji ScopeTenantSessions & syncPanelPermissions.');

    tenancy()->initialize($existingTenant);
    try {
        $middleware = new ScopeTenantSessions();

        // Kasus A: GET non-JSON dengan _tenant_id lama -> invalidate + regenerateToken + redirect ke fullUrl
        $session = new Store('test_session', new ArraySessionHandler(120));
        $session->start();
        $session->put(ScopeSessions::$tenantIdKey, 'deleted_tenant_old');
        $session->put('stale_key', 'should_be_cleared');
        $oldId = $session->getId();
        $oldToken = $session->token();

        $getRequest = Request::create('http://demo.schienetren.test/admin', 'GET');
        $getRequest->setLaravelSession($session);

        $response = $middleware->handle($getRequest, fn () => response('next'));
        assert($response instanceof RedirectResponse, 'GET mismatch non-JSON harus redirect ke fullUrl agar cookie sesi baru langsung tersimpan.');
        assert($response->getTargetUrl() === 'http://demo.schienetren.test/admin', 'Target redirect harus sesuai fullUrl.');
        assert($session->getId() !== $oldId, 'Session ID harus diregenerasi saat _tenant_id tidak cocok.');
        assert($session->token() !== $oldToken, 'CSRF token harus diregenerasi saat _tenant_id tidak cocok.');
        assert($session->get('stale_key') === null, 'Data session lama harus di-invalidate.');
        assert((string) $session->get(ScopeSessions::$tenantIdKey) === (string) $existingTenant->getTenantKey(), '_tenant_id baru harus di-set ke tenant saat ini.');

        // Kasus B: session tenant cocok -> tetap utuh & lanjut ke $next
        $session->put('valid_key', 'keep_me');
        $sameId = $session->getId();
        $okResponse = $middleware->handle($getRequest, fn () => response('ok'));
        assert($okResponse->getContent() === 'ok', 'Session valid harus lanjut ke $next.');
        assert($session->getId() === $sameId, 'Session valid tidak boleh di-invalidate.');
        assert($session->get('valid_key') === 'keep_me', 'Data session valid harus tetap ada.');

        // Kasus C: POST mismatch -> tetap invalidate + regenerateToken tanpa redirect
        $session->put(ScopeSessions::$tenantIdKey, 'deleted_tenant_old');
        $postRequest = Request::create('http://demo.schienetren.test/admin', 'POST');
        $postRequest->setLaravelSession($session);
        $postResponse = $middleware->handle($postRequest, fn () => response('post-next'));
        assert($postResponse->getContent() === 'post-next', 'POST mismatch harus lanjut agar VerifyCsrfToken memproses dengan token baru.');
        assert((string) $session->get(ScopeSessions::$tenantIdKey) === (string) $existingTenant->getTenantKey(), '_tenant_id harus direset ke tenant aktif.');
        echo "[PASS] ScopeTenantSessions (GET redirect, POST invalidate, session valid) lulus.\n";

        // 6. Verifikasi PermissionService::syncPanelPermissions() dalam transaksi rollback (non-destruktif)
        DB::beginTransaction();
        try {
            $synced = app(PermissionService::class)->syncPanelPermissions(
                panelId: 'tenant',
                permissionModelClass: TenantPermission::class,
                roleModelClass: TenantRole::class,
                roleName: 'owner',
                guardName: 'tenant',
            );

            assert(count($synced) > 0, 'syncPanelPermissions harus menghasilkan permission dari resource panel tenant.');
            $ownerRole = TenantRole::where('name', 'owner')->where('guard_name', 'tenant')->first();
            assert($ownerRole !== null, 'Role owner harus ada pada tenant.');
            $samplePerm = $synced[0];
            $lastPerm = $synced[count($synced) - 1];
            assert($ownerRole->hasPermissionTo($samplePerm), "Role owner harus memiliki permission {$samplePerm}.");
            assert($ownerRole->hasPermissionTo($lastPerm), "Role owner harus memiliki permission {$lastPerm}.");
            echo '[PASS] PermissionService::syncPanelPermissions() menyinkronkan ' . count($synced) . " permission panel tenant ke role owner.\n";
        } finally {
            DB::rollBack();
        }
    } finally {
        tenancy()->end();
    }

    echo "ALL CHECKS PASSED!\n";
} finally {
    config(['cache.default' => $originalCacheDefault]);
    if ($insertedSessionIds !== []) {
        DB::connection($sessionConnection)->table($sessionTable)->whereIn('id', $insertedSessionIds)->delete();
    }
    $dbCacheTable = (string) config('cache.stores.database.table', 'cache');
    $dbLockTable = (string) (config('cache.stores.database.lock_table') ?: 'cache_locks');
    $dbCacheConn = config('cache.stores.database.connection') ?: config('tenancy.database.central_connection', 'mysql');
    if ($insertedCacheKeys !== [] && Schema::connection($dbCacheConn)->hasTable($dbCacheTable)) {
        DB::connection($dbCacheConn)->table($dbCacheTable)->whereIn('key', $insertedCacheKeys)->delete();
    }
    if ($insertedLockKeys !== [] && Schema::connection($dbCacheConn)->hasTable($dbLockTable)) {
        DB::connection($dbCacheConn)->table($dbLockTable)->whereIn('key', $insertedLockKeys)->delete();
    }
    if (File::isDirectory($tempStorageDir)) {
        File::deleteDirectory($tempStorageDir);
    }
}
