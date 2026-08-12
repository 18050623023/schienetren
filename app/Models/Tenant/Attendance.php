<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{

    protected $fillable = [
        'employee_assignment_id',
        'date',
        'overtime',
        'requires_schedule_review',
        'review_status',
        'reviewed_by',
        'attendance_type',
        'status',
        'notes',
    ];

    public function employeeAssignment()
    {
        return $this->belongsTo(EmployeeAssignment::class);
    }

    public function employee()
    {
        return $this->employeeAssignment()->belongsTo(Employee::class);
    }

    public function logs()
    {
        return $this->hasMany(AttendanceLog::class);
    }

    public function corrections()
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    public function reviewBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
