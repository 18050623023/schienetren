<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\PermissionRegistrar;

class EmployeeAssignment extends Model
{

    protected $fillable = [
        'employee_id',
        'branch_id',
        'work_schedule_id',
        'start_date',
        'end_date',
    ];

    // Compensation Flow
    //     $assignment = EmployeeAssignment::with([
    //          'roles',
    //          'compensations.package.components'
    //          ])->find($id);

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function workSchedule()
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    public function compensationAssignments()
    {
        return $this->hasMany(CompensationAssignment::class);
    }

    public function employeeRoleAssignments()
    {
        return $this->hasMany(EmployeeRoleAssignment::class);
    }

    public function attendance()
    {
        return $this->hasMany(Attendance::class);
    }

    


    // public function employeeRoles()
    // {
    //     return $this->belongsToMany(EmployeeRole::class, 'employee_role_assignments', 'employee_assignment_id', 'employee_role_id');
    // }

    public function roles()
    {
        return $this->belongsToMany(config('permission.models.role'), 'employee_role_assignments', 'employee_assignment_id', app(PermissionRegistrar::class)->pivotRole);
    }
}
