<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, CentralConnection, HasRoles;


    // protected $guard_name = 'web';
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone',
        'email',
        'password',
        'email_verified_at',
        'wallet_balance',
        'point_balance',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'wallet_balance' => 'decimal:2',
            'point_balance' => 'decimal:2',
        ];
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    protected $cachedActiveSubscriptions = [];

    /**
     * Mendapatkan langganan aktif pengguna saat ini.
     * @param int|null $excludeId ID langganan yang ingin dikecualikan dari pencarian.
     * @param string|null $type Tipe plan (misal: 'base' atau 'addon'). Jika null, mencari base plan.
     */
    public function getActiveSubscription($excludeId = null, $type = 'base')
    {
        $cacheKey = ($excludeId ?? 'null') . '_' . ($type ?? 'null');

        if (array_key_exists($cacheKey, $this->cachedActiveSubscriptions)) {
            return $this->cachedActiveSubscriptions[$cacheKey];
        }

        $query = $this->subscriptions()
            ->where('status', 'active')
            ->whereHas('plan', function ($q) use ($type) {
                if ($type) {
                    $q->where('type', $type);
                }
            });
        
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }
        
        $this->cachedActiveSubscriptions[$cacheKey] = $query->latest('valid_until')->first();
        
        return $this->cachedActiveSubscriptions[$cacheKey];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return $this->hasVerifiedEmail(); // Maybe requires super_admin role later, but keeping as is
        }

        if ($panel->getId() === 'portal') {
            return true; // Anyone can access their own portal
        }

        return true;
    }
}
