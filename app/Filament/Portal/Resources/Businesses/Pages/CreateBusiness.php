<?php

namespace App\Filament\Portal\Resources\Businesses\Pages;

use App\Filament\Portal\Resources\Businesses\BusinessResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateBusiness extends CreateRecord
{
    protected static string $resource = BusinessResource::class;

    public function mount(): void
    {
        parent::mount();

        $user = \Illuminate\Support\Facades\Auth::user();
        $activeSubscription = $user->getActiveSubscription();

        // dd($activeSubscription);

        if (!$activeSubscription) {
            \Filament\Notifications\Notification::make()
                ->warning()
                ->title('Langganan Diperlukan')
                ->body('Silakan pilih paket langganan untuk dapat membuat bisnis baru.')
                ->send();
                
            $this->redirect(\App\Filament\Portal\Pages\Billing::getUrl());
            return;
        }

        $maxTenants = $activeSubscription->plan->features[\App\Enums\TenantFeature::TENANT->value] ?? 0;

        if ($user->tenants()->count() >= $maxTenants) {
            Notification::make()
                ->warning()
                ->title('Kuota Maksimal')
                ->body('Kuota toko Anda sudah penuh. Silakan upgrade paket langganan Anda.')
                ->send();
                
            $this->redirect(\App\Filament\Portal\Pages\Billing::getUrl());
        }
    }
}
