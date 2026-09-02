<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\UserSubscription;

class AutoRenewSubscriptions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscriptions:auto-renew';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Auto-renew expiring subscriptions using tenant wallet balance';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting auto-renewal process...');

        $expiringSubscriptions = UserSubscription::with('user', 'plan')
            ->where('status', 'active')
            ->where('auto_renew', true)
            ->whereDate('valid_until', '<=', now()->addDay())
            ->get();

        foreach ($expiringSubscriptions as $subscription) {
            $user = $subscription->user;
            $plan = $subscription->plan;
            $price = $subscription->price_at_purchase;

            if ($user->wallet_balance >= $price) {
                $user->decrement('wallet_balance', $price);
                
                $user->walletTransactions()->create([
                    'type' => 'debit',
                    'amount' => $price,
                    'description' => 'Auto-renewal: ' . $plan->name,
                ]);

                $newSubscription = UserSubscription::create([
                    'user_id' => $user->id,
                    'plan_id' => $plan->id,
                    'price_at_purchase' => $price,
                    'status' => 'pending',
                    'auto_renew' => true,
                ]);

                \App\Services\BillingService::activateSubscription($newSubscription);

                $this->info("Renewed {$plan->name} for user {$user->name}");
            } else {
                $subscription->update([
                    'auto_renew' => false,
                    // If it's already expired today
                    'status' => now()->startOfDay()->greaterThan($subscription->valid_until) ? 'expired' : 'active',
                ]);
                $this->warn("Insufficient balance to renew {$plan->name} for user {$user->name}");
            }
        }

        $this->info('Starting scheduled subscriptions activation process...');
        
        $scheduledSubscriptions = UserSubscription::with('user', 'plan')
            ->where('status', 'scheduled')
            ->get();
            
        foreach ($scheduledSubscriptions as $scheduled) {
            $user = $scheduled->user;
            $activeSub = $user->getActiveSubscription(null, 'base');
            
            // If they don't have an active subscription, or it's expired
            if (!$activeSub || now()->startOfDay()->greaterThan($activeSub->valid_until)) {
                if ($activeSub && $activeSub->status === 'active') {
                   $activeSub->update(['status' => 'expired']);
                }

                $scheduled->update([
                    'status' => 'active',
                ]);

                // Sync features to tenant if it's a base plan
                if ($scheduled->plan && $scheduled->plan->type === 'base') {
                    $tenant = $scheduled->payment ? $scheduled->payment->tenant : $user->tenants->first();
                    if ($tenant) {
                        \App\Services\BillingService::applyBasePlanFeaturesToTenant($tenant, $scheduled->plan);
                    }
                }

                $this->info("Activated scheduled subscription {$scheduled->plan->name} for user {$user->name}");
            }
        }

        $this->info('Auto-renewal process completed.');
    }
}
