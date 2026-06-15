<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class HolidayTemplate extends Model
{
    

    protected $fillable = [
        'branch_id',
        'name',
        'type',
        'repeat',
        'month',
        'day',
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
