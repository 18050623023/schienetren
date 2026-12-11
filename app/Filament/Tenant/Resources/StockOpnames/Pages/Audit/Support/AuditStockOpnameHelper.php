<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Support;

use App\Models\Tenant\StockOpname;

class AuditStockOpnameHelper
{
    public static function generateReference(): string
    {
        // Ambil prefix dokumen dari SettingsPage (fallback 'SO' jika kosong/belum diatur).
        $cleanPrefix = rtrim(trim((string) settingTenant('stock_opname_prefix', 'SO')), '-');
        $prefix = ($cleanPrefix !== '' ? strtoupper($cleanPrefix) : 'SO').'-'.now()->format('ym').'-';

        // Cari nomor urut tertinggi bulan berjalan (termasuk record soft-deleted) agar tidak
        // pernah bentrok constraint UNIQUE ketika sebelumnya ada opname yang dihapus/dibatalkan.
        $lastReference = StockOpname::withTrashed()
            ->where('reference', 'like', $prefix.'%')
            ->orderByRaw('LENGTH(reference) DESC')
            ->orderByDesc('reference')
            ->value('reference');

        $nextSequence = $lastReference
            ? ((int) substr($lastReference, strlen($prefix))) + 1
            : 1;

        return $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
    }

    public static function isAudited($record, $stockOpname): bool
    {
        return $stockOpname
            && $stockOpname->items()
                ->where('product_id', $record->id)
                ->exists();
    }

}
