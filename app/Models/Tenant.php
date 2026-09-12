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
        'user_id',
        'subscription_id',
        'version'
    ];

    public function getOwnerId()
    {
        return $this->user_id;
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
            'user_id',
            'subscription_id',
            'data',
            'version',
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
        parent::booted();

        static::creating(function ($tenant) {
            if (Auth::check() && !Auth::user()->hasRole('super_admin')) {
                $tenant->user_id = Auth::id();
            }

            // $tenant->data = [
            //     'features' => \App\Enums\TenantFeature::getDefaults(),
            //     'addons' => [],
            // ];

            // $tenant->save();
        });


        // Edit data version tenant
        // static::updating(function ($tenant) {
        //     $tenant->version = $tenant->version + 1;
        // });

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
        // Ganti 'name' dengan nama kolom yang menyimpan nama perusahaan/tenant
        return $this->business_name;
    }

    public function hasFeatureCode(\App\Enums\TenantFeature $feature): bool
    {
        static $featureCache = [];
        $cacheKey = $this->id . '_' . $feature->value;

        if (array_key_exists($cacheKey, $featureCache)) {
            return $featureCache[$cacheKey];
        }

        $featureCache[$cacheKey] = tenancy()->central(function () use ($feature) {
            // 1. Ambil subscription yang terkait dengan tenant ini
            $subscription = $this->subscription;
            
            if (!$subscription || $subscription->status !== 'active') {
                return false;
            }

            // 2. Cek apakah fitur ini ada di paket (Plan) bawaannya
            $hasInPlan = $subscription->plan->planFeatures()
                ->whereHas('feature', function ($query) use ($feature) {
                    $query->where('code', $feature->value);
                })->exists();

            if ($hasInPlan) {
                return true;
            }

            // 3. Jika tidak ada di paket, cek apakah dia membeli Addon untuk fitur ini
            // (Misalnya melalui relasi $this->subscriptionAddons() )
            $hasInAddons = $this->subscriptionAddons()
                ->whereHas('addon.addonFeatures.feature', function ($query) use ($feature) {
                    $query->where('code', $feature->value);
                })
                ->where(function($query) {
                    $query->whereNull('ends_at')
                          ->orWhere('ends_at', '>=', now());
                })
                ->exists();

            return $hasInAddons;
        });

        return $featureCache[$cacheKey];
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
                throw new \Exception("Data tenant sedang diubah oleh proses lain (Race Condition). Silakan coba lagi.");
            }

            // Sesuaikan state model di memory agar sinkron
            $this->version = $expectedVersion + 1;
            $this->syncChanges();
            
            return true;
        }

        return false;
    }


}
