<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Stancl\Tenancy\Database\Concerns\CentralConnection;

class TopupPackage extends Model
{
    use CentralConnection;

    protected $fillable = [
        'name',
        'price',
        'received_balance',
        'is_active',
    ];
}
