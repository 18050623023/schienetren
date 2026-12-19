<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class GoodsReceiptItemSerial extends Model
{
    protected $fillable = [
        'goods_receipt_item_id',
        'serial_number',
        'product_serial_id',
        'note',
    ];

    public function goodsReceiptItem()
    {
        return $this->belongsTo(GoodsReceiptsItem::class, 'goods_receipt_item_id');
    }

    public function productSerial()
    {
        return $this->belongsTo(ProductSerial::class);
    }

    /**
     * Pecah input serial number mentah (dipisahkan baris baru atau koma) menjadi daftar string bersih.
     *
     * @return list<string>
     */
    public static function parseSerialNumbers(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $parts = preg_split('/[\r\n,]+/', $raw) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $sn): bool => $sn !== ''));
    }
}
