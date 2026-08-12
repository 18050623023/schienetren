<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class RepairPhoto extends Model
{
    protected $fillable = [
        'repair_device_id',
        'type',
        'path',
        'taken_by',
    ];
}
