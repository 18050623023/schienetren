<?php

namespace Database\Seeders;

use App\Models\Tenant\Permission;
use App\Models\Tenant\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class TenantRetailRolesSeeder extends Seeder
{
    /**
     * Role bawaan khusus tenant mode Ritel (store_mode = 'retail').
     * Idempoten: aman dijalankan pada tenant baru maupun tenant ritel eksisting
     * tanpa menghapus role custom yang sudah dibuat owner.
     */
    public function run(): void
    {
        // 1. Hapus permanen role bawaan khusus servis jika masih ada
        $serviceRoleIds = Role::withTrashed()
            ->where('guard_name', 'tenant')
            ->whereIn('name', ['teknisi', 'customer_service'])
            ->pluck('id')
            ->all();

        if (! empty($serviceRoleIds)) {
            DB::table('role_has_permissions')->whereIn('role_id', $serviceRoleIds)->delete();
            DB::table('model_has_roles')->whereIn('role_id', $serviceRoleIds)->delete();
            Role::withTrashed()->whereIn('id', $serviceRoleIds)->forceDelete();
        }

        // 2. Pastikan role bawaan ritel tersedia (owner, kasir, gudang)
        $owner = Role::withTrashed()->firstOrCreate(
            ['name' => 'owner', 'guard_name' => 'tenant']
        );
        if ($owner->trashed()) {
            $owner->restore();
        }

        $kasir = Role::withTrashed()->firstOrCreate(
            ['name' => 'kasir', 'guard_name' => 'tenant']
        );
        if ($kasir->trashed()) {
            $kasir->restore();
        }

        $gudang = Role::withTrashed()->firstOrCreate(
            ['name' => 'gudang', 'guard_name' => 'tenant']
        );
        if ($gudang->trashed()) {
            $gudang->restore();
        }

        // 3. Kumpulkan seluruh permission yang tersedia di DB tenant
        $existingPermissions = Permission::where('guard_name', 'tenant')
            ->pluck('name')
            ->flip()
            ->all();

        $pickExisting = static function (array $candidates) use ($existingPermissions): array {
            return array_values(array_filter(
                $candidates,
                static fn (string $name) => isset($existingPermissions[$name])
            ));
        };

        $expand = static function (array $slugs, array $actions): array {
            $list = [];
            foreach ($slugs as $slug) {
                foreach ($actions as $action) {
                    $list[] = "{$action}:{$slug}";
                }
            }

            return $list;
        };

        // Owner: seluruh permission aktif (non-service) yang tersedia
        $ownerPerms = array_values(array_filter(
            array_keys($existingPermissions),
            static fn (string $name) => app(\App\Services\PermissionService::class)->isPermissionNameEnabledForTenant($name)
        ));
        if (! empty($ownerPerms)) {
            $owner->syncPermissions($ownerPerms);
        }

        // Kasir: operasional POS & penjualan ritel + manajemen pelanggan walk-in + lihat katalog/stok/master pembayaran
        $kasirPerms = $pickExisting(array_merge(
            $expand(['sale'], ['viewAny', 'view', 'create', 'update', 'delete']),
            $expand(['client'], ['viewAny', 'view', 'create', 'update']),
            $expand(['product', 'stock', 'payment_method', 'discount', 'tax', 'branch'], ['viewAny', 'view']),
        ));
        $kasir->syncPermissions($kasirPerms);

        // Gudang: operasional katalog, stok, opname, transfer, & pengadaan (PO, GR, Supplier)
        $gudangPerms = $pickExisting(array_merge(
            $expand([
                'product',
                'category',
                'unit',
                'brand',
                'stock',
                'stock_movement',
                'stock_opname',
                'stock_transfer',
                'purchase_order',
                'goods_receipts',
                'supplier',
            ], ['viewAny', 'view', 'create', 'update', 'delete']),
            $expand(['branch'], ['viewAny', 'view']),
        ));
        $gudang->syncPermissions($gudangPerms);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
