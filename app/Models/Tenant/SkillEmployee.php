<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class SkillEmployee extends Model
{


    protected $fillable = [
        'employee_id',
        'skill_specialization_id',
        'skill_level_id',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function skillSpecialization()
    {
        return $this->belongsTo(SkillSpecialization::class);
    }

    public function skillLevel()
    {
        return $this->belongsTo(SkillLevel::class);
    }
}
