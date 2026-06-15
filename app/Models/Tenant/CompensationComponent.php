<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class CompensationComponent extends Model
{
    
    protected $fillable = [
        'compensation_package_id',
        'name',
        'type',
        'calc_type',
        'value',
        'based_on',
    ];
}
