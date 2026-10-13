<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class HrPayroll extends Model
{
    protected $guarded = ['id'];

    protected static function booted()
    {
        static::observe(\App\Observers\Tenant\HrPayrollObserver::class);
    }

    public function employee()
    {
        return $this->belongsTo(\App\Models\Tenant\Employee::class);
    }

    public function compensationPackage()
    {
        return $this->belongsTo(\App\Models\Tenant\CompensationPackage::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(\App\Models\Tenant\PaymentMethod::class);
    }

    public function items()
    {
        return $this->hasMany(HrPayrollItem::class);
    }

    public function branch()
    {
        return $this->belongsTo(\App\Models\Tenant\Branch::class);
    }
}
