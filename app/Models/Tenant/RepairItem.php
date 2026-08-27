<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class RepairItem extends Model
{
    protected $fillable = [
        'repair_device_id',
        'product_variant_id',
        'qty',
        'price',
        'discount_type',
        'discount_value',
        'subtotal_item',
    ];

    protected static function booted(): void
    {
        static::saving(function (RepairItem $item) {
            $qty = $item->qty ?? 1;
            $price = $item->price ?? 0;
            $discount = $item->discount_value ?? 0;
            
            if ($item->discount_type === 'percentage') {
                $discount = ($price * $qty) * ($discount / 100);
            }
            
            $item->qty = $qty;
            $item->price = $price;
            $item->subtotal_item = ($qty * $price) - $discount;
        });
    }

    public function repairDevice()
    {
        return $this->belongsTo(RepairDevice::class);
    }

    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function repairItemWarranties()
    {
        return $this->hasMany(RepairItemWarranty::class);
    }
}
