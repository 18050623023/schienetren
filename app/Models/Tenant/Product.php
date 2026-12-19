<?php

namespace App\Models\Tenant;

use App\Models\Concerns\HasTenantLimits;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class Product extends Model
{
    use SoftDeletes, HasTenantLimits;

    use \App\Traits\HasDeletableFiles;

    public array $deletableFileColumns = ['image'];
    public array $deletableFileDirectories = ['images/product'];

    // protected $guarded = [];

    // fillable

    protected $fillable = [
        'code',
        'name',
        'warranty_unit',
        'warranty_value',
        'description',
        'brand_id',
        'unit_id',
        'image',
        'has_sn',
        'has_variant',
        'is_include_service',
        'type',
    ];


    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }


    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    public function getCategoryAttribute()
    {
        return $this->categories?->first();
    }

    public function compatibleModels()
    {
        return $this->belongsToMany(DeviceModel::class, 'device_model_product');
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stockOpnames()
    {
        return $this->hasMany(StockOpname::class);
    }

    public function stockOpnameItems()
    {
        return $this->hasMany(StockOpnameItem::class);
    }

    public function serials()
    {
        return $this->hasManyThrough(ProductSerial::class, ProductVariant::class);
    }

    /**
     * Cek apakah produk sudah memiliki riwayat stok, mutasi, opname, atau serial number.
     * Dipakai bersama oleh ProductForm, ProductImporter, dan Product::updating() untuk mengunci
     * perubahan type & has_sn agar saldo angka dan daftar serial tidak menjadi inkonsisten.
     */
    public function hasInventoryTrackingHistory(): bool
    {
        if (! $this->exists) {
            return false;
        }

        $schema = Schema::connection($this->getConnectionName());

        if ($schema->hasTable('stocks') && $this->stocks()->where('stock', '>', 0)->exists()) {
            return true;
        }

        if ($schema->hasTable('stock_movements') && $this->stockMovements()->exists()) {
            return true;
        }

        if ($schema->hasTable('stock_opname_items') && $this->stockOpnameItems()->exists()) {
            return true;
        }

        $variantIds = $this->variants()->withTrashed()->select('id');

        if ($schema->hasTable('product_serials') && ProductSerial::whereIn('product_variant_id', $variantIds)->exists()) {
            return true;
        }

        if (
            $schema->hasTable('goods_receipt_item_serials')
            && $schema->hasTable('goods_receipts_items')
            && $schema->hasTable('purchase_order_items')
            && GoodsReceiptItemSerial::whereHas(
                'goodsReceiptItem.purchaseOrderItem',
                fn (Builder $q) => $q->whereIn('product_variant_id', $variantIds)
            )->exists()
        ) {
            return true;
        }

        return false;
    }

    public function purcahases()
    {
        return $this->hasMany(PurchaseOrder::class);
    }
    
    public function scopeInStock(Builder $query, ?int $branchId = null, ?int $variantId = null): Builder
    {
        return $query->whereHas('stocks', function (Builder $stockQuery) use ($branchId, $variantId) {
            $stockQuery->where('stock', '>', 0)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->when($variantId, fn ($q) => $q->where('product_variant_id', $variantId));
        });
    }

    public function getStock(?int $branchId = null, ?int $variantId = null): int
    {
        return (int) $this->stocks()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($variantId, fn ($q) => $q->where('product_variant_id', $variantId))
            ->sum('stock');
    }

    protected static function booted(): void
    {
        parent::booted();

        static::creating(function ($product) {
            $check = static::checkProductLimit();
            if (!$check->passed) {
                throw new \Exception($check->message);
            }
        });

        static::saving(function (self $product): void {
            // Mode toko ritel tidak mendukung produk bertipe jasa (selaras dengan ProductForm).
            if (function_exists('tenant_is_retail') && tenant_is_retail() && $product->type === 'service') {
                throw new DomainException(__('Service items are not allowed in Retail Store mode.'));
            }
        });

        static::updating(function (self $product): void {
            // Jaga integritas stok & serial: larang perubahan type atau has_sn setelah ada riwayat inventori.
            $typeChanged = $product->isDirty('type') && $product->getOriginal('type') !== $product->type;
            $hasSnChanged = $product->isDirty('has_sn') && (bool) $product->getOriginal('has_sn') !== (bool) $product->has_sn;

            if (($typeChanged || $hasSnChanged) && $product->hasInventoryTrackingHistory()) {
                throw new DomainException(__('Cannot change product type or serial tracking after stock, movements, or serial numbers exist.'));
            }
        });

        static::restoring(function ($product) {
            if (! static::checkProductLimit()->passed) {
                return false;
            }
        });
    }

    public static function checkProductLimit(?self $record = null): \App\DTOs\FeatureCheckResult
    {
        return self::checkFeatureLimit(
            \App\Enums\TenantFeature::MAX_PRODUCT,
            'product / spare part catalog items',
            null,
            $record
        );
    }
}
