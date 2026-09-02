<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Stancl\Tenancy\Database\Concerns\CentralConnection;

class PaymentMethod extends Model
{
    use CentralConnection;

    protected $fillable = [
        'name',
        'code',
        'type',
        'account_name',
        'account_number',
        'instructions',
        'admin_fee',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
