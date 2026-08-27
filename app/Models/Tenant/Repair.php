<?php

namespace App\Models\Tenant;

use App\Enums\RepairStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Repair extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'id',
        'code',
        'sequence',
        'branch_id',
        'client_id',
        'notes',
        'status',
        'delivered_at',
        'canceled_at',
        'approved_by',
        'created_by',
        'received_by',
        'canceled_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => RepairStatus::class,
        ];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function repairDevices()
    {
        return $this->hasMany(RepairDevice::class);
    }

    // public function repairItems()
    // {
    //     return $this->hasManyThrough(RepairItem::class, RepairDevice::class);
    // }

    public function repairInvoice()
    {
        return $this->hasOne(RepairInvoice::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function canceledBy()
    {
        return $this->belongsTo(User::class, 'canceled_by');
    }
}
