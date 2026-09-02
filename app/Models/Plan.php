<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class Plan extends Model
{
    use CentralConnection;

    protected $fillable = [
        'type',
        'name',
        'price',
        'duration',
        'duration_unit',
        'features',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'features' => 'array',
        'duration' => 'integer',
    ];

    public function userSubscriptions()
    {
        return $this->hasMany(UserSubscription::class);
    }

    /**
     * Menghitung tanggal kadaluarsa (valid_until) berdasarkan durasi plan.                                         
     */
    public function calculateValidUntil(?\Carbon\Carbon $startDate = null)
    {
        if (in_array($this->duration_unit, ['forever', 'one_time'])) {
            return null;
        }

        $validUntil = $startDate ? $startDate->copy() : now();

        return match ($this->duration_unit) {
            'day' => $validUntil->addDays($this->duration),
            'week' => $validUntil->addWeeks($this->duration),
            'month' => $validUntil->addMonths($this->duration),
            'year' => $validUntil->addYears($this->duration),
            default => $validUntil,
        };
    }
}
