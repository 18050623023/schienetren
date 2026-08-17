<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockTransfer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'from_branch_id',
        'to_branch_id',
        'date',
        'status',
        'notes',
        'created_by',
        'shipped_by',
        'received_by',
        'canceled_by',
        'shipped_at',
        'received_at',
        'canceled_at',
    ];

    protected static function booted()
    {
        static::updating(function ($transfer) {
            // Kita cek jika status sebelumnya in_transit dan tidak sedang diubah statusnya,
            // maka data utamanya tidak boleh berubah.
            if ($transfer->getOriginal('status') === 'in_transit' && $transfer->status === 'in_transit') {
                if ($transfer->isDirty(['from_branch_id', 'to_branch_id', 'date', 'code'])) {
                    throw new \Exception('Data utama mutasi tidak bisa diubah saat barang sedang dalam pengiriman.');
                }
            }
        });
    }


    public function fromBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockTransferItem::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function shippedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shipped_by');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function canceledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'canceled_by');
    }
}
