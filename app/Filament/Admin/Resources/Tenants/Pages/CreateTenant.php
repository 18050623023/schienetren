<?php

namespace App\Filament\Admin\Resources\Tenants\Pages;

use App\Filament\Admin\Resources\Tenants\TenantResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;


    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // ID = slug dari business_name
        $data['id'] = Str::slug($data['business_name']);

        $user = Auth::user();

        if (! $user->hasRole('super_admin')) {
            $data['user_id'] = $user->id();
        }


        return $data;
    }

    protected function afterCreate(): void
    {
        $tenant = $this->record;

        // Ambil domain dari form data (bukan dari properti model)
        $inputDomain = $this->data['domain'] ?? null;


         // 🔔 1. Tampilkan notifikasi proses migrasi
        Notification::make()
            ->title('Sedang memproses migrasi tenant...')
            ->body("Tenant {$tenant->id} sedang disiapkan, mohon tunggu sebentar.")
            ->info()
            ->persistent() // tetap muncul sampai ditutup atau diganti
            ->send();

        if (!empty($inputDomain)) {
            // Jika user isi domain di form → gunakan itu
            $domain = $inputDomain;
        } else {
            // Jika kosong → gunakan id tenant sebagai subdomain
            $domain = "{$tenant->id}.".env('TENANCY_CENTRAL_DOMAIN');
        }


        $tenant->domains()->create([
            'domain' => $domain,
        ]);


        // 🔥 Aktifkan tenant
        tenancy()->initialize($tenant);

        // 🔥 Jalankan migrasi
        $exitCode = Artisan::call('tenants:migrate', [
            '--tenants' => [$tenant->id],
        ]);

        // 🔥 Nonaktifkan tenant
        tenancy()->end();


        // Cek hasil migrasi
        if ($exitCode === 0) {
            Notification::make()
                ->title('Migrasi Tenant Berhasil')
                ->body("Database untuk tenant {$tenant->id} berhasil dimigrasi.")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Migrasi Tenant Gagal')
                ->body("Migrasi untuk tenant {$tenant->id} gagal dijalankan. Silakan cek log.")
                ->danger()
                ->send();
        }
    }
}
