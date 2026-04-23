<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class ProductSerial extends Model
{
    protected $fillable = [
        'branch_id',
        'product_variant_id',
        'serial_number',
        'status',
        'stock_movement_id',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function product_variant()
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function stock_movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    // public function stock_opname_items()
    // {
    //     return $this->hasMany(StockOpnameItem::class);
    // }

}
