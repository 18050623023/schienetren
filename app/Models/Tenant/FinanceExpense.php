<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinanceExpense extends Model
{
    use SoftDeletes;
    protected $guarded = ['id'];

    protected static function booted()
    {
        static::observe(\App\Observers\Tenant\FinanceExpenseObserver::class);
    }

    public function account()
    {
        return $this->belongsTo(FinanceAccount::class, 'finance_account_id');
    }

    public function paymentMethod()
    {
        return $this->belongsTo(\App\Models\Tenant\PaymentMethod::class);
    }
    
    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function branch()
    {
        return $this->belongsTo(\App\Models\Tenant\Branch::class);
    }
}
