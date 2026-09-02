<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSubscription extends Model
{
    use CentralConnection;

    protected $fillable = [
        'user_id',
        'plan_id',
        'payment_id',
        'price_at_purchase',
        'valid_until',
        'auto_renew',
        'status',
    ];

    protected $casts = [
        'valid_until' => 'date',
        'auto_renew' => 'boolean',
        'price_at_purchase' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
