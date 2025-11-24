<?php

namespace App\Models;

use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Models\Tenant as ModelsTenant;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;

class Tenant extends ModelsTenant implements TenantWithDatabase, HasName
{
    use HasDatabase, HasDomains, SoftDeletes;

    protected $fillable = [
        'id',
        'business_name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function getCustomColumns(): array
    {
        return [
            'id',
            'business_name',
            'business_type',
            'owner_name',
            'owner_email',
            'phone',
            'address',
            // 'subscription_plan',
            // 'subscription_status',
            // 'trial_ends_at',
            // 'subscription_ends_at',
            // 'settings',
            // 'branding',
            // 'features',
            'is_active',
        ];
    }

    public function getFilamentName(): string
    {
        // Ganti 'name' dengan nama kolom yang menyimpan nama perusahaan/tenant
        return $this->name;
    }
}
