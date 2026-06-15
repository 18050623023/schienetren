<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class EmployeeLeaveBalance extends Model
{
    
    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'period_start',
        'period_end',
        'quota',
        'used',
        'remaining',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class);
    }
}
