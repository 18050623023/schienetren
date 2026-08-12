<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class RepairTechnician extends Model
{
    protected $fillable = [
        'repair_device_id',
        'employee_assignment_id',
        'role',
        'compensation_component_id',
        'commission_rate',
        'commission_amount',
    ];
}
