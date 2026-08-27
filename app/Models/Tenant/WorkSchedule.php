<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
// use Illuminate\Database\Eloquent\SoftDeletes;

class WorkSchedule extends Model
{
    // use SoftDeletes;



    protected $fillable = ['name','is_active']; //teknisi siang, admin malam

    public function employeeAssignments()
    {
        return $this->hasMany(EmployeeAssignment::class);
    }


    public function days()
    {
        return $this->hasMany(WorkScheduleDay::class);
    }

    public function workScheduleToday()
    {
        return $this->hasOne(WorkScheduleDay::class)
            ->where('day_of_week', now()->dayOfWeekIso);
    }

}
