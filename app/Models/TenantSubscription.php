<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantSubscription extends Model
{
    protected $fillable = [
        'tenant_id',
        'plan_id',
        'price_at_purchase',
        'valid_until',
        'auto_renew',
        'payment_method',
        'receipt_path',
        'status',
    ];

    protected $casts = [
        'valid_until' => 'date',
        'auto_renew' => 'boolean',
        'price_at_purchase' => 'decimal:2',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
