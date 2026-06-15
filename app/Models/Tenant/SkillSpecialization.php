<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class SkillSpecialization extends Model
{
    protected $fillable = [
        'name', //Hardware, Software, Network
    ];

    public function skill()
    {
        return $this->hasMany(SkillEmployee::class);
    }
}
