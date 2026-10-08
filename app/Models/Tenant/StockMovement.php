<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    protected $fillable = [
        'branch_id',
        'product_id',
        'product_variant_id',
        'direction',
        'quantity',
        'note',
        'source_type',
        'source_id',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    // product Serial
    public function productSerials()
    {
        return $this->belongsToMany(productSerial::class, 'stock_movement_serials')->withTimestamps();
    }
}
