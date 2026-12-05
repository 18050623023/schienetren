<?php

namespace App\Filament\Admin\Resources\Tenants\Pages;

use App\Filament\Admin\Resources\Tenants\TenantResource;
use App\Services\TenantManagerService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.components.tenant-creating-notification')
                    ->viewData([
                        'title' => __('Creating tenant...'),
                        'body' => __('Tenant database, migrations, and initial data are being prepared. Please wait a moment and do not close this page.'),
                    ]),
                $this->getFormContentComponent(),
            ]);
    }

    protected function handleRecordCreation(array $data): Model
    {
        try {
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
    //     // 🔔 Tampilkan notifikasi proses migrasi berjalan di background
    //     Notification::make()
    //         ->title('Sedang memproses setup tenant...')
    //         ->body("Tenant {$tenant->id} sedang disiapkan di background, mohon tunggu beberapa saat.")
    //         ->info()
    //         ->send();
    // }

    protected function getCreatedNotification(): ?Notification
    {
        $tenant = $this->record;

        return Notification::make()
            ->success()
            ->title(__('Tenant created successfully'))
            ->body(__('Tenant :name (:id) along with its database and initial data is ready to use.', [
                'name' => $tenant->business_name,
                'id' => $tenant->id,
            ]));
    }
}
