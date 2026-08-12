<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class Tax extends Model
{
    protected $fillable = [
        'code',
        'name',
        'rate',
        'type',
        'description',
        'is_active',
    ];
}
