<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{

    use SoftDeletes;

    protected $fillable = [
        'name',
        'phone',
        'whatsapp',
        'address',
    ];

    public function repair()
    {
        return $this->hasMany(Repair::class);
    }

}
