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
