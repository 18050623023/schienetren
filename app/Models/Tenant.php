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
        'store_mode',
        'is_active',
        'user_id',
        'subscription_id',
        'version',
        'landing_template',
    ];

    public function getOwnerId()
    {
        return $this->user_id;
    }

    /**
     * Normalisasi template landing page agar hanya nilai pada whitelist yang tersimpan di kolom JSON `data`.
     */
    public function setLandingTemplateAttribute(?string $value): void
    {
        $this->attributes['landing_template'] = \App\Services\Cms\LandingTemplateResolver::normalizeTemplate($value);
    }

    protected $casts = [
        'is_active' => 'boolean',
        'data' => 'array',
        'version' => 'integer',
    ];

    public static function getCustomColumns(): array
    {
        return [
            'id',
            'business_name',
            'store_mode',
            'user_id',
            'subscription_id',
            'data',
            'version',
            'is_active',
        ];
    }

    protected static function booted()
    {
        parent::booted();

        static::creating(function ($tenant) {
            if (empty($tenant->store_mode)) {
                $tenant->store_mode = 'service';
            }

            if (!in_array($tenant->store_mode, ['service', 'retail'], true)) {
                throw new \InvalidArgumentException("Mode toko tidak valid: {$tenant->store_mode}.");
            }

            if (Auth::check() && !User::isBypassSubscriptionUser(Auth::user())) {
                $tenant->user_id = Auth::id();
            }
        });

        static::updating(function ($tenant) {
            $originalMode = $tenant->getOriginal('store_mode');

            if (
                $originalMode !== null
                && $originalMode !== ''
                && $tenant->isDirty('store_mode')
                && $tenant->store_mode !== $originalMode
            ) {
                throw new \RuntimeException('Mode toko (store_mode) bersifat permanen dan tidak dapat diubah setelah bisnis dibuat.');
            }
        });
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

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function subscriptionAddons(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SubscriptionAddon::class);
    }

    public function getFilamentName(): string
    {
        return $this->business_name;
    }

    protected static array $featureCache = [];

    public static function flushFeatureCache(): void
    {
        self::$featureCache = [];
    }

    /**
     * Ambil nilai dari fitur (Bisa berupa boolean true/false atau integer kuota/limit)
     */
    public function getFeatureValue(\App\Enums\TenantFeature $feature)
    {
        $cacheKey = $this->id . '_' . $feature->value;

        if (array_key_exists($cacheKey, self::$featureCache)) {
            return self::$featureCache[$cacheKey];
        }

        self::$featureCache[$cacheKey] = $this->run(function () use ($feature) {
            $limit = \Illuminate\Support\Facades\DB::table('tenant_feature_limits')
                ->where('feature_code', $feature->value)
                ->where('is_expired', false)
                ->first();

            if (!$limit) {
                return false;
            }

            if ($limit->feature_type === 'boolean') {
                return ($limit->max_value == 1 || $limit->max_value === 'true');
            }

            if ($limit->feature_type === 'limit') {
                if ($limit->max_value === null || $limit->max_value === '' || $limit->max_value === 'unlimited' || $limit->max_value === '-1') {
                    return null; // null = Unlimited
                }
                return (int) $limit->max_value;
            }

            return $limit->max_value;
        });

        return self::$featureCache[$cacheKey];
    }

    /**
     * Cek apakah tenant memiliki hak akses ke fitur (Return Boolean murni)
     * Tetap dipertahankan agar tidak merusak kode yang sudah ada.
     */
    public function hasFeatureCode(\App\Enums\TenantFeature $feature): bool
    {
        // 0. Cek parent feature dependency (misal: ATTENDANCE_GEOFENCE -> ATTENDANCE -> EMPLOYEE)
        $parent = $feature->parentFeature();
        if ($parent !== null && !$this->hasFeatureCode($parent)) {
            return false;
        }

        // Fitur khusus servis selalu non-aktif pada tenant mode ritel
        if (($this->store_mode ?? 'service') === 'retail' && $feature->isServiceOnly()) {
            return false;
        }

        // Fitur yang toggle-nya khusus mode ritel (misal CLIENT) selalu aktif pada mode servis/non-ritel
        if (($this->store_mode ?? 'service') !== 'retail' && $feature->isRetailToggleOnly()) {
            return true;
        }

        // 1. Cek dari jatah paket langganan (tenant_feature_limits)
        $value = $this->getFeatureValue($feature);
        // Untuk tipe limit, null berarti unlimited (aktif); false atau 0 berarti non-aktif.
        $hasSubscription = $value === null || (bool) $value;
        if (!$hasSubscription) {
            return false;
        }

        // 2. Cek status toggle on/off dari pengaturan tenant (FeatureToggle)
        // Kita bungkus dengan $this->run() agar aman saat diakses dari Central Panel (Admin Utama)
        $isToggleEnabled = $this->run(function () use ($feature) {
            $toggle = \App\Models\Tenant\FeatureToggle::where('feature_code', $feature->value)->first();
            return $toggle ? (bool) $toggle->is_enabled : true;
        });

        if (!$isToggleEnabled) {
            return false;
        }

        return true;
    }

    /**
     * Menyimpan data dengan Optimistic Locking.
     * Menggunakan query builder agar kita tahu jumlah baris yang berhasil diupdate.
     */
    public function saveWithLock()
    {
        $dirty = $this->getDirty();
        
        if (count($dirty) > 0) {
            $expectedVersion = $this->version;

            // Tambahkan increment version ke data yang akan diupdate
            $updateData = array_merge($dirty, [
                'version' => $expectedVersion + 1
            ]);

            // Eksekusi UPDATE dengan klausa WHERE version = X
            $affected = static::where($this->getKeyName(), $this->getKey())
                ->where('version', $expectedVersion)
                ->update($updateData);

            if ($affected === 0) {
                throw new \Exception(__('Tenant data is being modified by another process. Please try again.'));
            }

            // Sesuaikan state model di memory agar sinkron
            $this->version = $expectedVersion + 1;
            $this->syncChanges();
            
            return true;
        }

        return false;
    }

    /**
     * Ambil atau buat otomatis Client default (Pelanggan Umum).
     * Digunakan untuk transaksi walk-in POS maupun saat pelanggan khusus tidak dipilih.
     */
    public function getDefaultClient()
    {
        return $this->run(function () {
            $defaultName = trim((string) settingTenant('default_client_name', 'Pelanggan Umum')) ?: 'Pelanggan Umum';

            $client = \App\Models\Tenant\Client::withTrashed()
                ->where('name', $defaultName)
                ->first();

            if ($client) {
                if ($client->trashed()) {
                    $client->restore();
                }

                return $client;
            }

            return \App\Models\Tenant\Client::create([
                'name' => $defaultName,
                'phone' => '-',
                'whatsapp' => '-',
                'address' => 'Pelanggan Walk-in',
            ]);
        });
    }
}
