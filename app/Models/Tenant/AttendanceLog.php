<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class AttendanceLog extends Model
{

    protected $fillable = [
        'attendance_id',
        'employee_assignment_id',
        'logged_at',
        'photo',
        'latitude',
        'longitude',
        'accuracy',
        'distance',
        'late_minutes',
        'early_minutes',
        'type',
        'notes',
    ];

    public function attendance()
    {
        return $this->belongsTo(Attendance::class);
    }

    public function employeeAssignment()
    {
        return $this->belongsTo(EmployeeAssignment::class);
    }
}
