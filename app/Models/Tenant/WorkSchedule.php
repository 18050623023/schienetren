<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class WorkSchedule extends Model
{


    protected $fillable = ['name','is_active']; //teknisi siang, admin malam

    public function employeeAssignments()
    {
        return $this->hasMany(EmployeeAssignment::class);
    }


    public function days()
    {
        return $this->hasMany(WorkScheduleDay::class);
    }
}
