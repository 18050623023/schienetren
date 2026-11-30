<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tax extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'rate',
        'type',
        'description',
        'is_active',
    ];

    protected $casts = [
        'rate' => 'float',
        'is_active' => 'boolean',
    ];

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function calculateForAmount(float $taxableAmount): float
    {
        $base = max(0, $taxableAmount);
        $rate = max(0, (float) ($this->rate ?? 0));

        if ($this->type === 'percentage') {
            return round($base * ($rate / 100), 2);
        }

        return $rate;
    }

    public function formattedRate(): string
    {
        $rate = (float) ($this->rate ?? 0);
        if ($this->type === 'percentage') {
            $clean = fmod($rate, 1.0) === 0.0 ? (string) (int) $rate : rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.');
            return "{$clean}%";
        }

        return 'Rp ' . number_format($rate, 0, ',', '.');
    }
}
