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
        'position',
        'estimated_finish',
        'finished_at',
    ];

    public function casts(): array
    {
        return [
            'status' => RepairDeviceStatus::class,
            'checklist' => 'array',
        ];
    }

    protected static function booted()
    {
        static::updated(function (RepairDevice $device) {
            if ($device->isDirty('status')) {
                $repair = $device->repair;
                if (!$repair) return;

                // Ambil array of string dari Enum values
                $statuses = $repair->repairDevices()->pluck('status')->map(fn($s) => $s instanceof \BackedEnum ? $s->value : $s);

                // Cek berdasarkan string value
                $hasStatus = fn($statusEnum) => $statuses->contains($statusEnum->value);
                
                $hasChecking = $hasStatus(\App\Enums\RepairDeviceStatus::Checking);
                $hasWaitingConfirmation = $hasStatus(\App\Enums\RepairDeviceStatus::WaitingConfirmation);
                $hasReadyPickup = $hasStatus(\App\Enums\RepairDeviceStatus::ReadyPickup);
                
                // Kumpulkan value dari status in-progress
                $inProgressStatuses = [
                    \App\Enums\RepairDeviceStatus::Todo->value,
                    \App\Enums\RepairDeviceStatus::InProgress->value,
                    \App\Enums\RepairDeviceStatus::WaitingParts->value,
                    \App\Enums\RepairDeviceStatus::QC->value,
                ];
                $hasInProgress = $statuses->intersect($inProgressStatuses)->isNotEmpty();

                $newRepairStatus = null;

                if ($hasChecking) {
                    $newRepairStatus = \App\Enums\RepairStatus::Checking;
                } elseif ($hasWaitingConfirmation) {
                    $newRepairStatus = \App\Enums\RepairStatus::WaitingConfirmation;
                } elseif ($hasReadyPickup && $hasInProgress) {
                    $newRepairStatus = \App\Enums\RepairStatus::PartialyDone;
                } elseif ($hasInProgress) {
                    $newRepairStatus = \App\Enums\RepairStatus::InService;
                } elseif ($hasReadyPickup) {
                    $newRepairStatus = \App\Enums\RepairStatus::ReadyToPickup;
                } else {
                    $hasCancel = $hasStatus(\App\Enums\RepairDeviceStatus::Cancel);
                    $hasNotPossible = $hasStatus(\App\Enums\RepairDeviceStatus::NotPossible);
                    
                    if ($hasNotPossible) {
                        $newRepairStatus = \App\Enums\RepairStatus::NotPossible;
                    } elseif ($hasCancel) {
                        $newRepairStatus = \App\Enums\RepairStatus::Cancel;
                    }
                }

                // Update jika status baru ditemukan dan berbeda dengan status saat ini.
                // Status 'Delivered' diabaikan karena merupakan aksi final di tingkat Repair.
                if ($newRepairStatus && 
                    $newRepairStatus !== $repair->status && 
                    $repair->status !== \App\Enums\RepairStatus::Delivered) {
                    
                    $repair->update(['status' => $newRepairStatus]);
                }
            }
        });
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

    public function repairItems()
    {
        return $this->hasMany(RepairItem::class);
    }

    public function repairPhotos()
    {
        return $this->hasMany(RepairPhoto::class);
    }

    public function primaryTechnician()
    {
        return $this->hasOne(RepairTechnician::class)->where('role', 'primary');
    }

    // Untuk mengambil semua teknisi (termasuk assistant dan qc)
    public function technicians()
    {
        return $this->hasMany(RepairTechnician::class);
    }
}
