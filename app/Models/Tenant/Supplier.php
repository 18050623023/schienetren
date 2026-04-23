<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = [
        'name',
        'company',
        'whatsapp',
        'description',
        'address',
        'is_active',
    ];
}
