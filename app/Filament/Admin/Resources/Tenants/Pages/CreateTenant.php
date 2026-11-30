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
                        'title' => 'Sedang memproses pembuatan tenant...',
                        'body' => 'Database, migrasi, dan data awal tenant sedang disiapkan. Mohon tunggu sebentar dan jangan tutup halaman ini.',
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
                ->title('Gagal menyimpan')
                ->body($e->getMessage())
                ->danger()
                ->send();

            throw new Halt();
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
            ->title('Tenant berhasil dibuat')
            ->body("Tenant {$tenant->business_name} ({$tenant->id}) beserta database dan data awalnya sudah siap digunakan.");
    }
}
