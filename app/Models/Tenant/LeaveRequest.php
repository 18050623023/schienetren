<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
use App\Contracts\Ownable;

class LeaveRequest extends Model implements Ownable
{
    

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'total_days',
        'reason',
        'status',
        'notes',
        'approved_by',
        'rejected_by',
        'approved_at',
        'rejected_at',
    ];

    // protected static function booted(): void
    // {
    //     static::creating(function ($leaveRequest) {
    //         $leaveType = $leaveRequest->leaveType;

    //         if (! $leaveType->requires_approval) {
    //             $leaveRequest->status = 'approved';
    //             $leaveRequest->approved_at = now();
    //         } else {
    //             $leaveRequest->status = 'pending';
    //         }
    //     });
    // }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejectedBy()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function attachments()
    {
        return $this->hasMany(LeaveAttachment::class);
    }

    /**
     * @inheritDoc
     */
    public function getOwnerId()
    {
        return $this->employee->user_id ?? null;
    }
}
