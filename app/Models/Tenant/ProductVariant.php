<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{

    protected $guarded = [];

    protected $fillable = [
        'product_id',
        'name',
        'sku',
        'purchase_price',
        'sale_price',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function productSerial()
    {
        return $this->hasMany(ProductSerial::class);
    }

    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    // stockmovement
    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }
}
