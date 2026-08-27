<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\TenantSubscription;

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

        $expiringSubscriptions = TenantSubscription::with('tenant', 'plan')
            ->where('status', 'active')
            ->where('auto_renew', true)
            ->whereDate('valid_until', '<=', now()->addDay())
            ->get();

        foreach ($expiringSubscriptions as $subscription) {
            $tenant = $subscription->tenant;
            $plan = $subscription->plan;
            $price = $subscription->price_at_purchase;

            if ($tenant->wallet_balance >= $price) {
                $tenant->decrement('wallet_balance', $price);
                
                $tenant->walletTransactions()->create([
                    'type' => 'debit',
                    'amount' => $price,
                    'description' => 'Auto-renewal: ' . $plan->name,
                ]);

                $subscription->valid_until = \Carbon\Carbon::parse($subscription->valid_until)->add($plan->duration, $plan->duration_unit);
                $subscription->save();

                $this->info("Renewed {$plan->name} for tenant {$tenant->business_name}");
            } else {
                $subscription->update([
                    'auto_renew' => false,
                    // If it's already expired today
                    'status' => now()->startOfDay()->greaterThan($subscription->valid_until) ? 'expired' : 'active',
                ]);
                $this->warn("Insufficient balance to renew {$plan->name} for tenant {$tenant->business_name}");
            }
        }

        $this->info('Auto-renewal process completed.');
    }
}
