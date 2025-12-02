<?php

namespace App\Models;

use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Models\Tenant as ModelsTenant;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class Tenant extends ModelsTenant implements TenantWithDatabase, HasName
{
    use HasDatabase, HasDomains, SoftDeletes;

    protected $fillable = [
        'id',
        'business_name',
        'user_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted()
    {
        static::creating(function ($tenant) {
            if (Auth::check() && !Auth::user()->hasRole('super_admin')) {
                $tenant->user_id = Auth::id();
            }
        });
    }

    public static function getCustomColumns(): array
    {
        return [
            'id',
            'business_name',
            'user_id',
            // 'business_type',
            // 'owner_name',
            // 'owner_email',
            // 'phone',
            // 'address',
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

    // Relasi Domain custom ke Tenant
    public function domain(): HasOne
    {
        return $this->hasOne(Domain::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getFilamentName(): string
    {
        // Ganti 'name' dengan nama kolom yang menyimpan nama perusahaan/tenant
        return $this->business_name;
    }

}
