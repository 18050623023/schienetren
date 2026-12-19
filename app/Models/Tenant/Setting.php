<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected $casts = [
        'value' => 'json',
    ];

    protected static function booted(): void
    {
        // Bersihkan cache tenant settings setiap kali ada perubahan agar nilai selalu sinkron
        $flush = static function (): void {
            if (function_exists('settingTenant')) {
                settingTenant(null, null, true);
            }
        };

        static::saved($flush);
        static::deleted($flush);
    }
}
