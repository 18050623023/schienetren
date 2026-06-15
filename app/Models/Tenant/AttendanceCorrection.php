<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class AttendanceCorrection extends Model
{

    protected $fillable = [
        'attendance_id',
        'employee_assignment_id',
        'date',
        'actual_time_in',
        'actual_time_out',
        'status',
        'reason',
        'requested_by',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    public function attendance()
    {
        return $this->belongsTo(Attendance::class);
    }

    public function employeeAssignment()
    {
        return $this->belongsTo(EmployeeAssignment::class);
    }

    public function RequestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function ReviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

}
