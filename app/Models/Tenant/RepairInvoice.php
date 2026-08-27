<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RepairInvoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'repair_id',
        'invoice_date',
        'invoice_number',
        'due_date',
        'subtotal',
        'discount_id',
        'discount_type',
        'discount_value',
        'tax_id',
        'tax_rate',
        'tax_amount',
        'shipping_fee',
        'grand_total',
        'paid_amount',
        'remaining_amount',
        'status',
    ];

    public function repair()
    {
        return $this->belongsTo(Repair::class);
    }

    public function tax()
    {
        return $this->belongsTo(Tax::class);
    }

    public function discount()
    {
        return $this->belongsTo(Discount::class);
    }
}
