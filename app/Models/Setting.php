<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use \Stancl\Tenancy\Database\Concerns\CentralConnection;

    protected $fillable = ['key', 'value'];

    protected $casts = [
        'value' => 'json',
    ];

    protected static function booted(): void
    {
        // Bersihkan cache central settings setiap kali ada perubahan agar nilai selalu sinkron
        $flush = static function (): void {
            if (function_exists('settingCentral')) {
                settingCentral(null, null, true);
            }
        };

        static::saved($flush);
        static::deleted($flush);
    }
}
