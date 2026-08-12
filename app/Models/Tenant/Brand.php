<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{

    protected $fillable = [
        'name',
        'description',
        'type',
    ];


    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function repairDevices()
    {
        return $this->hasMany(RepairDevice::class);
    }

    public function scopeForProduct($query)
    {
        return $query->whereIn('type', ['product', 'both']);
    }

    public function scopeForDevice($query)
    {
        return $query->whereIn('type', ['device', 'both']);
    }
}
