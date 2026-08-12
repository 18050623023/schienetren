<?php

namespace App\Filament\Admin\Resources\Tenants\Pages;

use App\Filament\Admin\Resources\Tenants\TenantResource;
use App\Jobs\SetupTenant;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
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

        // Cek apakah database sudah terdaftar
        if (checkTenantDatabase($data['id'])) {
            Notification::make()
                ->title('Gagal menyimpan')
                ->body('Database Sudah terdaftar')
                ->danger()
                ->send();

            throw new Halt();
        }

        // Jika bukan super admin, maka user_id = null
        $user = Auth::user();

        if (! $user->hasRole('super_admin')) {
            $data['user_id'] = $user->id();
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $tenant = $this->record;

         // 🔔 1. Tampilkan notifikasi proses migrasi
        Notification::make()
            ->title('Sedang memproses migrasi tenant...')
            ->body("Tenant {$tenant->id} sedang disiapkan, mohon tunggu sebentar.")
            ->info()
            ->persistent() // tetap muncul sampai ditutup atau diganti
            ->send();


        // $tenant->domains()->create([
        //     'domain' => $this->data['domain'],
        // ]);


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
