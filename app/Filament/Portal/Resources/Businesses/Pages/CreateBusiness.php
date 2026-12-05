<?php

namespace App\Filament\Portal\Resources\Businesses\Pages;

use App\Enums\TenantFeature;
use App\Filament\Portal\Pages\Billing;
use App\Filament\Portal\Resources\Businesses\BusinessResource;
use App\Models\User;
use App\Services\TenantManagerService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateBusiness extends CreateRecord
{
    protected static string $resource = BusinessResource::class;

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.components.tenant-creating-notification')
                    ->viewData([
                        'title' => __('Processing store creation...'),
                        'body' => __('Database, migrations, and initial store data are being prepared. Please wait a moment and do not close this page.'),
                    ]),
                $this->getFormContentComponent(),
            ]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    public function mount(): void
    {
        parent::mount();

        $user = Auth::user();
        if (User::isBypassSubscriptionUser($user)) {
            return;
        }

        $activeSubscription = $user->getActiveSubscription();

        // dd($activeSubscription);

        if (! $activeSubscription) {
            Notification::make()
                ->warning()
                ->title(__('Subscription Required'))
                ->body(__('Please choose a subscription plan to create a new business.'))
                ->send();

            redirect(Billing::getUrl());

            return;
        }

        $maxTenants = $activeSubscription->plan->getFeatureValue(TenantFeature::TENANT) ?? 0;
        // dd($activeSubscription->plan);
        if ($user->tenants()->count() >= $maxTenants) {
            Notification::make()
                ->warning()
                ->title(__('Quota Limit Reached'))
                ->body(__('Your store quota is full. Please upgrade your subscription plan.'))
                ->send();

            redirect(Billing::getUrl());

            return;
        }
    }

    protected function handleRecordCreation(array $data): Model
    {
        try {
            // 1. Ambil user yang sedang login
            $user = Auth::user();
            // 2. Cari subscription aktif milik user ini
            $activeSubscription = $user->getActiveSubscription();
            if (! $activeSubscription && ! User::isBypassSubscriptionUser($user)) {
                // Jika Anda ingin mencegah user membuat bisnis tanpa langganan aktif:
                throw new \Exception(__('You must have an active subscription before creating a Business/Tenant.'));
            }
            // Sisipkan ID subscription ke data tenant yang akan dibuat (jika ada)
            if ($activeSubscription) {
                $data['subscription_id'] = $activeSubscription->id;
            }

            return TenantManagerService::createTenant($data);
        } catch (\Exception $e) {
            Notification::make()
                ->title(__('Failed to save'))
                ->body($e->getMessage())
                ->danger()
                ->send();

            throw new Halt;
        }
    }

    // protected function afterCreate(): void
    // {
    //     $tenant = $this->record;
    //
    //     // 1. Tampilkan notifikasi proses migrasi
    //     \Filament\Notifications\Notification::make()
    //         ->title('Sedang memproses pembuatan toko...')
    //         ->body("Toko {$tenant->business_name} sedang disiapkan di background, mohon tunggu beberapa saat.")
    //         ->info()
    //         ->send();
    // }

    protected function getCreatedNotification(): ?Notification
    {
        $tenant = $this->record;

        return Notification::make()
            ->success()
            ->title(__('Store created successfully'))
            ->body(__('Store :name along with its database and initial data is ready to use.', ['name' => $tenant->business_name]));
    }
}
