<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Http\Middleware\SetLocale;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class User extends Authenticatable implements FilamentUser, HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use CentralConnection, HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone',
        'email',
        'locale',
        'password',
        'email_verified_at',
        'role',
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
        ];
    }

    public function preferredLocale(): string
    {
        return SetLocale::normalizeLocale($this->locale)
            ?? SetLocale::normalizeLocale(settingCentral('default_locale'))
            ?? (string) config('app.locale', 'en');
    }

    public function canBypassSubscription(): bool
    {
        $bypassRoles = (array) settingCentral('central_bypass_roles', ['super_admin']);

        return ! empty($bypassRoles) && $this->hasRole($bypassRoles);
    }

    public static function isBypassSubscriptionUser(?AuthenticatableContract $user): bool
    {
        return $user instanceof self && $user->canBypassSubscription();
    }

    public function getActiveSubscription()
    {
        // Mengambil subscription user yang statusnya aktif,
        // dan belum kedaluwarsa (opsional, tergantung struktur tabel Anda)
        return $this->subscriptions()
            ->where('status', 'active')
            ->where('ends_at', '>=', now()) // Jika ada kolom expired
            ->latest()
            ->first();
    }

    public function getScheduledSubscription()
    {
        return $this->subscriptions()
            ->where('status', 'scheduled')
            ->orderBy('starts_at', 'asc')
            ->first();
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return $this->hasVerifiedEmail() && ($this->role === 'super_admin' || $this->canBypassSubscription());
        }

        if ($panel->getId() === 'portal') {
            return true; // Anyone can access their own portal
        }

        return true;
    }
}
