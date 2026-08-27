<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
use App\Contracts\Ownable;

class EmployeeLeaveBalance extends Model implements Ownable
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

    /**
     * @inheritDoc
     */
    public function getOwnerId()
    {
        return $this->employee->user_id ?? null;
    }
}
