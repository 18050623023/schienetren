<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class RepairWarrantyClaim extends Model
{
    protected $fillable = [
        'repair_item_warranty_id',
        'claim_date',
        'problem',
        'solution',
        'notes',
        'status',
        'handled_by',
    ];

    public function repairItemWarranty()
    {
        return $this->belongsTo(RepairItemWarranty::class);
    }

    public function handledBy()
    {
        return $this->belongsTo(User::class);
    }
}
