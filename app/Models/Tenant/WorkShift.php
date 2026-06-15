<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class WorkShift extends Model
{
    protected $fillable = [
        'name',
        'start_time',
        'end_time',
        'break_minutes',
    ];

    public function scheduleDays()
    {
        return $this->hasMany(WorkScheduleDay::class);
    }
}
