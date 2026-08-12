<?php

namespace App\Models\Tenant;

use App\Enums\RepairDeviceStatus;
use Illuminate\Database\Eloquent\Model;

class RepairDevice extends Model
{
    protected $table = 'repair_devices';
    protected $fillable = [
        'id',
        'repair_id',
        'device_type_id',
        'brand_id',
        'model',
        'serial_number',
        'imei',
        'color',
        'accessories',
        'checklist',
        'problems',
        'diagnosis',
        'notes',
        'status',
        'estimated_finish',
        'finished_at',
        'assigned_to',
    ];

    public function casts(): array
    {
        return [
            'status' => RepairDeviceStatus::class,
            'checklist' => 'array',
        ];
    }

    public function repair()
    {
        return $this->belongsTo(Repair::class);
    }

    public function deviceType()
    {
        return $this->belongsTo(DeviceType::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function assignedTo()
    {
        return $this->belongsTo(EmployeeAssignment::class);
    }

    public function repairItems()
    {
        return $this->hasMany(RepairItem::class);
    }
}
