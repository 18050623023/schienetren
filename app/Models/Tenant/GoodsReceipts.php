<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class GoodsReceipts extends Model
{
    

    protected $fillable = [
        'code',
        'purchase_order_id',
        'received_by',
        'date',
        'status',
        'notes',
    ];

    protected static function booted()
    {
        static::observe(\App\Observers\Tenant\GoodsReceiptsObserver::class);
    }


    public function canDelete()
    {
        return $this->status === 'canceled';
    }

    public function items()
    {
        return $this->hasMany(GoodsReceiptsItem::class, 'goods_receipt_id');
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
