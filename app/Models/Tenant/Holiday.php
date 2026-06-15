<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    

    protected $fillable = [
        'branch_id',
        'holiday_template_id',
        'name',
        'date',
        'type',
        'is_active',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function holidayTemplate()
    {
        return $this->belongsTo(HolidayTemplate::class);
    }
}
