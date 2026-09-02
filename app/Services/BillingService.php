<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\UserSubscription;
use App\Models\WalletTransaction;

class BillingService
{
    /**
     * Setujui pembayaran (Top Up atau Langganan)
     */
    public static function approvePayment(Payment $payment)
    {
        $payment->update([
            'status' => 'success',
            'paid_at' => now(),
        ]);

        if ($payment->type === 'subscription') {
            // Find subscription linked to payment
            $subscription = UserSubscription::where('payment_id', $payment->id)->first();
            if ($subscription) {
                self::activateSubscription($subscription);
            }
        } elseif ($payment->type === 'wallet_topup') {
            // Provide received_balance from metadata if available, otherwise fallback to subtotal (not amount, so admin_fee is excluded)
            $metadata = $payment->metadata ?? [];
            $receivedBalance = $metadata['received_balance'] ?? $payment->subtotal;

            WalletTransaction::create([
                'tenant_id' => $payment->tenant_id,
                'user_id' => $payment->user_id,
                'payment_id' => $payment->id,
                'type' => 'deposit',
                'amount' => $receivedBalance,
                'description' => 'Top Up Saldo',
            ]);

            $payment->user->increment('wallet_balance', $receivedBalance);
        }
    }

    /**
     * Tolak pembayaran (Top Up atau Langganan)
     */
    public static function rejectPayment(Payment $payment)
    {
        $payment->update([
            'status' => 'failed',
        ]);

        if ($payment->type === 'subscription') {
            $subscription = UserSubscription::where('payment_id', $payment->id)->first();
            if ($subscription) {
                $subscription->update(['status' => 'cancelled']);
            }
        }
    }

    /**
     * Mengaktifkan langganan dan mengakumulasi waktu dari langganan aktif sebelumnya jika paketnya sama.
     * Mengubah langganan aktif sebelumnya menjadi expired.
     */
    public static function activateSubscription(UserSubscription $subscription)
    {
        $plan = $subscription->plan;
        $user = $subscription->user;
        
        if (!$plan || !$user) {
            return;
        }

        $payment = $subscription->payment;
        $tenant = $payment ? $payment->tenant : $user->tenants->first();

        if ($plan->type === 'addon') {
            if ($tenant) {
                $addonKey = $plan->features['addon_key'] ?? null;
                if ($addonKey) {
                    $currentData = $tenant->data ?? [];
                    $addons = $currentData['addons'] ?? [];
                    
                    $currentValidUntil = $addons[$addonKey] ?? null;
                    $startDate = ($currentValidUntil && \Carbon\Carbon::parse($currentValidUntil)->isFuture()) 
                        ? \Carbon\Carbon::parse($currentValidUntil) 
                        : now();
                        
                    $validUntil = $plan->calculateValidUntil($startDate);
                    
                    $addons[$addonKey] = $validUntil ? $validUntil->toDateTimeString() : null;
                    $currentData['addons'] = $addons;
                    $tenant->update(['data' => $currentData]);
                    
                    $subscription->update([
                        'status' => 'active',
                        'valid_until' => $validUntil,
                    ]);
                }
            }
            return;
        }

        // --- Logic untuk BASE Plan ---
        $activeSubscription = $user->getActiveSubscription($subscription->id, 'base');

        if ($activeSubscription && $activeSubscription->plan) {
            $oldPlan = $activeSubscription->plan;
            
            if ($plan->id == $oldPlan->id) {
                // Same plan: extend
                $startDate = $activeSubscription->valid_until ? $activeSubscription->valid_until->copy() : now();
                $activeSubscription->update(['status' => 'expired']);
                
                $validUntil = $plan->calculateValidUntil($startDate);
                $subscription->update([
                    'status' => 'active',
                    'valid_until' => $validUntil,
                ]);
            } elseif ($plan->price >= $oldPlan->price) {
                // Upgrade: active immediately, forfeit old plan
                $startDate = now();
                $activeSubscription->update(['status' => 'expired']);
                
                $validUntil = $plan->calculateValidUntil($startDate);
                $subscription->update([
                    'status' => 'active',
                    'valid_until' => $validUntil,
                ]);
            } else {
                // Downgrade: scheduled
                $startDate = $activeSubscription->valid_until ? $activeSubscription->valid_until->copy() : now();
                
                $validUntil = $plan->calculateValidUntil($startDate);
                $subscription->update([
                    'status' => 'scheduled',
                    'valid_until' => $validUntil,
                ]);
            }
        } else {
            // No active plan: active immediately
            $startDate = now();
            $validUntil = $plan->calculateValidUntil($startDate);
            
            $subscription->update([
                'status' => 'active',
                'valid_until' => $validUntil,
            ]);
        }

        // Terapkan fitur ke Tenant jika langganan BASE aktif
        if ($subscription->status === 'active' && $tenant) {
            self::applyBasePlanFeaturesToTenant($tenant, $plan);
        }
    }

    /**
     * Menyinkronkan fitur dari Plan ke Tenant
     */
    public static function applyBasePlanFeaturesToTenant(\App\Models\Tenant $tenant, \App\Models\Plan $plan)
    {
        $currentData = $tenant->data ?? [];
        $features = $currentData['features'] ?? \App\Enums\TenantFeature::getDefaults();
        
        $planFeatures = $plan->features ?? [];
        
        // Reset fitur ke default dulu jika dibutuhkan, 
        // tapi dalam kasus ini kita overwrite saja sesuai default lalu enable yang ada di plan
        $features = \App\Enums\TenantFeature::getDefaults();
        
        foreach ($planFeatures as $featureKey => $featureValue) {
            if (array_key_exists($featureKey, $features)) {
                $features[$featureKey] = $featureValue;
            }
        }
        
        $currentData['features'] = $features;
        $tenant->update(['data' => $currentData]);
    }
}
