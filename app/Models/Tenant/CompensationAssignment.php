<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class CompensationAssignment extends Model
{
    
    protected $fillable = [
        'employee_assignment_id',
        'compensation_package_id',
        'start_date',
        'end_date',
    ];

    public function assignment()
    {
        return $this->belongsTo(EmployeeAssignment::class);
    }

    public function package()
    {
        return $this->belongsTo(CompensationPackage::class);
    }
}
