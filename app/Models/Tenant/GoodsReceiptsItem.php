<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class GoodsReceiptsItem extends Model
{
    

    protected $fillable = [
        'goods_receipt_id',
        'purchase_order_item_id',
        'qty_received',
    ];

    public function goodsReceipt()
    {
        return $this->belongsTo(GoodsReceipts::class, 'goods_receipt_id');
    }

    public function purchaseOrderItem()
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }

    public function serials()
    {
        return $this->hasMany(GoodsReceiptItemSerial::class, 'goods_receipt_item_id');
    }

}
