<style>
    .pricing-grid {
        display: grid;
        grid-template-columns: repeat(1, minmax(0, 1fr));
        gap: 1.5rem;
    }
    @media (min-width: 768px) {
        .pricing-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 1024px) {
        .pricing-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    .pricing-card {
        display: flex;
        flex-direction: column;
        border-radius: var(--glass-radius-hero, 1.5rem);
        border: 1px solid var(--glass-border-strong, #e5e7eb);
        background-color: var(--glass-bg-hero, #ffffff);
        backdrop-filter: var(--glass-blur-hero, blur(14px));
        -webkit-backdrop-filter: var(--glass-blur-hero, blur(14px));
        padding: 1.5rem;
        transition: box-shadow 0.2s ease-in-out, border-color 0.2s ease-in-out, transform 0.2s ease-in-out;
        box-shadow: var(--glass-shadow-sm, 0 4px 6px -1px rgba(0, 0, 0, 0.1)), var(--glass-highlight-top, inset 0 1px 0 rgba(255, 255, 255, 0.5));
    }
    @media (min-width: 640px) {
        .pricing-card {
            padding: 2rem;
        }
    }
    .pricing-card:hover {
        box-shadow: var(--glass-shadow-md, 0 20px 25px -5px rgba(0, 0, 0, 0.1)), var(--glass-highlight-top, inset 0 1px 0 rgba(255, 255, 255, 0.5));
        transform: translateY(-2px);
    }
    .pricing-header {
        margin-bottom: 1rem;
    }
    .pricing-title {
        font-size: 1.125rem;
        font-weight: 600;
        line-height: 2rem;
        color: #111827;
    }
    .pricing-desc {
        margin-top: 0.5rem;
        font-size: 0.875rem;
        line-height: 1.5rem;
        color: #4b5563;
    }
    .pricing-price {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        gap: 0.25rem;
        margin-top: 1.5rem;
    }
    .pricing-price-amount {
        font-size: 1.875rem;
        line-height: 2.25rem;
        font-weight: 700;
        letter-spacing: -0.025em;
        color: #111827;
    }
    @media (min-width: 640px) {
        .pricing-price-amount {
            font-size: 2.25rem;
            line-height: 2.5rem;
        }
    }
    .pricing-price-duration {
        font-size: 0.875rem;
        font-weight: 600;
        line-height: 1.5rem;
        color: #4b5563;
    }
    .pricing-features-list {
        margin-top: 2rem;
        margin-bottom: 2rem;
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        font-size: 0.875rem;
        line-height: 1.5rem;
        color: #4b5563;
        flex-grow: 1; /* This pushes the button to the bottom */
    }
    .pricing-feature-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    
    /* Dark mode support: permukaan card otomatis mengikuti token --glass-* di html.dark */
    .dark .pricing-title, .dark .pricing-price-amount { color: #f9fafb; }
    .dark .pricing-desc, .dark .pricing-price-duration, .dark .pricing-features-list { color: #cbd5e1; }
</style>

<div class="pricing-grid">
    @forelse ($plans as $plan)

        <div class="pricing-card" style="position: relative;">
            @if ($currentPlanId && $plan->id === $currentPlanId)
                {{-- Tampilkan badge "Current Plan" di card yang sedang aktif --}}
                <div style="position: absolute; top: 0; left: 50%; transform: translateX(-50%) translateY(-50%);">
                    <span style="background-color: #10b981; color: white; padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); white-space: nowrap;">
                        {{ __('Current Plan') }}
                    </span>
                </div>
            @endif

            <div class="pricing-header">
                <h3 class="pricing-title">{{ $plan->name }}</h3>
                <p class="pricing-desc">{{ __('Perfect for scaling your business operations.') }}</p>
                <div class="pricing-price">
                    <span class="pricing-price-amount">Rp{{ number_format($plan->price, 0, ',', '.') }}</span>
                    <span class="pricing-price-duration">/{{ $plan->duration }} {{ \App\Services\TimeConversionService::translateUnit((string) $plan->duration_unit) }}</span>
                </div>
            </div>

            <ul role="list" class="pricing-features-list">
                @if(is_array($plan->features))
                    {{-- @dd($plan) --}}
                    @foreach($plan->features as $key => $value)
                    <li class="pricing-feature-item">
                        @php
                        $icon = 'heroicon-m-check-circle';
                        $iconColor = 'text-primary-600 dark:text-primary-400';

                        if ($currentPlanId) {
                            $currentPlan = $plans->firstWhere('id', $currentPlanId);
                            if ($currentPlan) {
                                // Cari tahu apakah fitur ini ada di paket saat ini
                                $isCurrentFeature = false;
                                // dd($currentPlan->features);
                                if (isset($currentPlan->features[$key])) {
                                    $currVal = is_array($currentPlan->features[$key]) ? ($currentPlan->features[$key]['value'] ?? null) : $currentPlan->features[$key];
                                    $checkVal = is_array($value) ? ($value['value'] ?? null) : $value;
                                    $isCurrentFeature = $currVal == $checkVal;
                                }
                                
                                // Coba tentukan tingkat upgrade yang sesuai
                                if ($isCurrentFeature) {
                                    // Jika fitur sama, tandai sebagai 'current' (bisa juga pakai warna abu-abu/muted)
                                    $icon = 'heroicon-o-check'; // Icon berbeda dari baru
                                    $iconColor = 'text-gray-400 dark:text-gray-600'; // Warna muted
                                } else {
                                    // Jika fitur tidak ada di paket saat ini, tandai sebagai 'included' (akan di-upgrade)
                                    $icon = 'heroicon-o-sparkles'; 
                                    $iconColor = 'text-emerald-500 dark:text-emerald-400'; // Warna hijau untuk upgrade
                                }
                            }
                        }
                        @endphp
                        <x-filament::icon
                            :icon="$icon"
                            :class="$iconColor"
                            style="width: 1.25rem; height: 1.25rem; flex-shrink: 0;"
                        />
                        
                        @php
                            $featureName = is_array($value) && isset($value['name']) ? $value['name'] : Str::headline($key);
                            $featureValue = is_array($value) && isset($value['value']) ? $value['value'] : $value;
                            $featureType = is_array($value) && isset($value['type']) ? $value['type'] : null;
                            $featureDescription = is_array($value) ? ($value['description'] ?? null) : null;
                            $isServiceOnly = is_array($value) && !empty($value['service_only']);
                        @endphp
                        @if($key === 'addon_key')
                            <span><span style="font-weight: 500;">{{ __('Addon') }}:</span> {{ is_string($featureValue) ? Str::headline($featureValue) : $featureValue }}</span>
                        @else
                            <div style="display: flex; flex-direction: column; gap: 0.125rem;">
                                <span style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.375rem;">
                                    <span>
                                        <span style="font-weight: 500;">{{ $featureName }}:</span>
                                        @if(is_bool($featureValue) || $featureType === 'boolean')
                                            {{ (bool)$featureValue ? __('Yes') : __('No') }}
                                        @else
                                            {{ $featureValue }}
                                        @endif
                                    </span>
                                    @if($isServiceOnly)
                                        <span style="display: inline-flex; align-items: center; border-radius: 9999px; background-color: #fef3c7; color: #92400e; padding: 0.0625rem 0.5rem; font-size: 0.6875rem; font-weight: 600; line-height: 1.25;">
                                            {{ __('Service Only') }}
                                        </span>
                                    @endif
                                </span>
                                @if($featureDescription)
                                    <span style="font-size: 0.75rem; line-height: 1.25; color: #6b7280;">{{ $featureDescription }}</span>
                                @endif
                            </div>
                        @endif
                    </li>
                    @endforeach
                @else
                    <li style="color: #9ca3af; font-style: italic;">{{ __('No specific features listed.') }}</li>
                @endif
            </ul>
            @if (!$currentPlanId || $plan->id !== $currentPlanId)
                <x-filament::button
                    wire:click="{{ isset($plan->is_addon) && $plan->is_addon ? 'buyAddonAction('.$plan->id.')' : 'subscribeToPlan('.$plan->id.')' }}"
                    color="primary"
                    style="width: 100%; display: flex; justify-content: center; margin-top: auto;"
                >
                    {{ __('Checkout Now') }}
                </x-filament::button>
            @endif
        </div>
    @empty
        <div style="grid-column: 1 / -1; text-align: center; color: #6b7280; padding: 2.5rem 0;">
            {{ __('No plans available at the moment. Please check back later.') }}
        </div>
    @endforelse
</div>
