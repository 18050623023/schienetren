<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class SkillLevel extends Model
{
    

    protected $fillable = [
        'name', // Junior, Senior, Advance
    ];

    public function skillEmployees()
    {
        return $this->hasMany(SkillEmployee::class);
    }
}
