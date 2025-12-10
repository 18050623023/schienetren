<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{

    protected $fillable = [
        'name',
        'description',
    ];
}
