<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class RepairPayment extends Model
{
    protected $fillable = [
        'repair_invoice_id',
        'type',
        'payment_method_id',
        'reference_number',
        'amount',
        'notes',
        'refund_reason',
        'payment_date',
        'created_by',
    ];

    protected static function booted()
    {
        static::observe(\App\Observers\Tenant\RepairPaymentObserver::class);
    }

    public function repairInvoice()
    {
        return $this->belongsTo(RepairInvoice::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
