<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Discount extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'type',
        'value',
        'min_transaction',
        'max_discount',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_transaction' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function repairInvoices(): HasMany
    {
        return $this->hasMany(RepairInvoice::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->whereDate('start_date', '<=', today())
            ->where(function (Builder $q): void {
                $q->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', today());
            });
    }

    /**
     * Hitung potongan diskon untuk subtotal tertentu beserta status kelayakan.
     *
     * @return array{eligible: bool, amount: float, capped: bool, reason: ?string}
     */
    public function calculateForSubtotal(float $subtotal): array
    {
        $subtotal = max(0, $subtotal);
        $minTransaction = max(0, (float) ($this->min_transaction ?? 0));

        if ($subtotal < $minTransaction) {
            return [
                'eligible' => false,
                'amount' => 0.0,
                'capped' => false,
                'reason' => 'Minimal transaksi Rp ' . number_format($minTransaction, 0, ',', '.') . ' untuk memakai diskon ' . $this->name . '.',
            ];
        }

        $value = max(0, (float) ($this->value ?? 0));
        $rawAmount = $this->type === 'percentage'
            ? round($subtotal * ($value / 100), 2)
            : min($subtotal, $value);

        $maxDiscount = max(0, (float) ($this->max_discount ?? 0));
        $capped = $maxDiscount > 0 && $rawAmount > $maxDiscount;
        $finalAmount = $capped ? $maxDiscount : $rawAmount;
        $finalAmount = min($subtotal, max(0, $finalAmount));

        return [
            'eligible' => true,
            'amount' => $finalAmount,
            'capped' => $capped,
            'reason' => null,
        ];
    }
}
