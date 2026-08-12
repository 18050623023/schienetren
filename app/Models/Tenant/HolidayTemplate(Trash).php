<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class HolidayTemplate extends Model
{


    protected $fillable = [
        'branch_id',
        'name',
        'type',
        'recurrence_type',
        'month',
        'day',
        'is_active',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function holidays()
    {
        return $this->hasMany(Holiday::class);
    }
}
