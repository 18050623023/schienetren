<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class CompensationPackage extends Model
{

    protected $fillable = ['name'];

    public function compensationAssignments()
    {
        return $this->hasMany(CompensationAssignment::class);
    }

    public function components() {
        return $this->hasMany(CompensationComponent::class);
    }
}
