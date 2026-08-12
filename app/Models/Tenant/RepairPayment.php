<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class RepairPayment extends Model
{
    protected $fillable = [
        'repair_invoice_id',
        'payment_method_id',
        'reference_number',
        'amount',
        'notes',
        'payment_date',
        'created_by',
    ];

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
