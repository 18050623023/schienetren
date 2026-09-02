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
use Illuminate\Support\Facades\DB;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

use App\Contracts\Ownable;

class Tenant extends ModelsTenant implements TenantWithDatabase, HasName, Ownable
{
    // use SoftDeletes;
    use HasDatabase, HasDomains;

    protected $fillable = [
        'id',
        'business_name',
        'is_active',
        'user_id'
    ];

    public function getOwnerId()
    {
        return $this->user_id;
    }

    protected $casts = [
        'is_active' => 'boolean',
        'data' => 'array',
    ];


    public static function getCustomColumns(): array
    {
        return [
            'id',
            'business_name',
            'user_id',
            'data',
            'is_active',
        ];
    }


    // protected function casts(): array
    // {
    //     return [
    //         'is_active' => 'boolean',
    //         'data' => 'array',
    //     ];
    // }

    protected static function booted()
    {
        static::creating(function ($tenant) {
            if (Auth::check() && !Auth::user()->hasRole('super_admin')) {
                $tenant->user_id = Auth::id();
            }

            $tenant->data = [
                'features' => \App\Enums\TenantFeature::getDefaults(),
                'addons' => [],
            ];

            // $tenant->save();
        });

        // static::deleting(function ($tenant) {
        //     $dbName = 'tenant__' . $tenant->id; // atau sesuai logic kamu

        //     DB::statement("DROP DATABASE IF EXISTS `$dbName`");
        // });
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


    public function walletTransactions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function getFilamentName(): string
    {
        // Ganti 'name' dengan nama kolom yang menyimpan nama perusahaan/tenant
        return $this->business_name;
    }

    public function hasFeature(\App\Enums\TenantFeature $feature): bool
    {
        return $this->data['features'][$feature->value] ?? false;
    }

    public function hasActiveAddon(\App\Enums\TenantAddon $addon): bool
    {
        $validUntil = $this->data['addons'][$addon->value] ?? null;
        if (!$validUntil) {
            return false;
        }
        
        return \Carbon\Carbon::parse($validUntil)->isFuture();
    }

    /**
     * Local Scope untuk memfilter tenant yang memiliki addon aktif.
     * Penggunaan: Tenant::withActiveAddon(TenantAddon::WHATSAPP_NOTIFICATION)->get()
     */
    public function scopeWithActiveAddon(Builder $query, \App\Enums\TenantAddon $addon): Builder
    {
        // Memanfaatkan syntax JSON query bawaan Laravel yang otomatis men-support berbagai DBMS
        return $query->where("data->addons->{$addon->value}", '>', now());
    }
}
