<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class DeviceType extends Model
{

    protected $fillable = [
        'name',
    ];

    public function checklists()
    {
        return $this->hasMany(ChecklistTemplate::class);
    }
}
