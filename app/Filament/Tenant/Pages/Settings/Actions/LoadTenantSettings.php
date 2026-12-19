<?php

namespace App\Filament\Tenant\Pages\Settings\Actions;

use App\Models\Tenant\FinanceAccount;
use App\Models\Tenant\Tax;
use App\Services\TenantLandingPageService;
use Closure;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

class LoadTenantSettings
{
    /**
     * Muat seluruh state awal untuk SettingsPage::mount().
     */
    public function execute(Collection $featureLimits): array
    {
        $settings = [
            // Hak Akses & Lokasi
            'tenant_bypass_roles' => settingTenant('tenant_bypass_roles', ['owner']),
            'tenant_cs_roles' => settingTenant('tenant_cs_roles', ['customer_service']),
            'tenant_technical_roles' => settingTenant('tenant_technical_roles', ['technician']),
            'default_latitude' => settingTenant('default_latitude', '-7.258137'),
            'default_longitude' => settingTenant('default_longitude', '112.749306'),
            'default_attendance_radius' => (int) settingTenant('default_attendance_radius', 10),

            // Prefix Dokumen
            'invoice_prefix' => settingTenant('invoice_prefix', 'INV'),
            'repair_prefix' => settingTenant('repair_prefix', 'REP'),
            'po_prefix' => settingTenant('po_prefix', 'PO'),
            'po_dp_prefix' => settingTenant('po_dp_prefix', 'PO-DP'),
            'pay_debt_prefix' => settingTenant('pay_debt_prefix', 'PAY'),
            'goods_receipt_prefix' => settingTenant('goods_receipt_prefix', 'GR'),
            'stock_transfer_prefix' => settingTenant('stock_transfer_prefix', 'TRF'),
            'stock_opname_prefix' => settingTenant('stock_opname_prefix', 'SO'),
            'journal_prefix' => settingTenant('journal_prefix', 'JRN'),
            'pos_prefix' => settingTenant('pos_prefix', 'POS'),
            'pay_repair_prefix' => settingTenant('pay_repair_prefix', 'PAY'),

            // Umum & Tampilan
            'color_primary' => settingTenant('color_primary', '#007bff'),
            'brand_name' => settingTenant('brand_name', 'Schienetren'),
            'default_locale' => settingTenant('default_locale', config('app.locale', 'en')),
            'brand_logo' => settingTenant('brand_logo'),
            'store_mode' => tenant_store_mode(),
            'store_tagline' => settingTenant('store_tagline', ''),
            'store_description' => settingTenant('store_description', ''),
            'store_whatsapp' => settingTenant('store_whatsapp', ''),
            'store_operating_hours' => settingTenant('store_operating_hours', ''),
            TenantLandingPageService::LANDING_SETTINGS_KEY => TenantLandingPageService::mergedLandingSettings(
                is_array($rawLanding = settingTenant(TenantLandingPageService::LANDING_SETTINGS_KEY)) ? $rawLanding : null
            ),

            // Nota & Notifikasi
            'default_client_name' => settingTenant('default_client_name', 'Pelanggan Umum'),
            'pos_default_tax_id' => $this->resolveValidDefaultTaxId(),
            'pos_receipt_footer_title' => settingTenant('pos_receipt_footer_title', 'Terima Kasih Atas Kunjungan Anda!'),
            'pos_receipt_footer_notes' => settingTenant('pos_receipt_footer_notes', 'Barang yang sudah dibeli dapat ditukar jika bergaransi resmi sesuai ketentuan toko.'),
            'repair_uncollected_days_limit' => (int) settingTenant('repair_uncollected_days_limit', 30),
            'repair_terms_and_conditions' => settingTenant('repair_terms_and_conditions', "1. Nota ini adalah bukti sah pengambilan perangkat. Harap dibawa saat mengambil perangkat.\n2. Garansi berlaku sesuai dengan kesepakatan jenis perbaikan dan tidak berlaku untuk kerusakan akibat kelalaian pengguna (jatuh, kena air, dll).\n3. Perangkat yang tidak diambil lebih dari 30 hari sejak pemberitahuan selesai, di luar tanggung jawab kami.\n4. Segel garansi yang rusak atau robek akan membatalkan garansi."),
            'repair_whatsapp_reminder_template' => settingTenant('repair_whatsapp_reminder_template', "Halo Kak {customer_name},\n\nKami menginformasikan bahwa tagihan servis Anda di {brand_name} (Tiket: {ticket_code}) memiliki sisa piutang sebesar *Rp {amount}* dengan tanggal jatuh tempo *{due_date}*.\n\nMohon konfirmasi atau pelunasan saat pengambilan unit. Terima kasih!"),
        ];

        $settings = array_merge(
            $settings,
            $this->resolveValidAccountIds([
                'finance_account_cash' => 1,
                'finance_account_inventory' => 2,
                'finance_account_ap' => 5,
                'finance_account_revenue_repair' => 4,
                'finance_account_salary_expense' => 6,
                'finance_account_general_expense' => 7,
            ]),
            (new ResolveAvailableFeatures)->toggleDefaults($featureLimits)
        );

        return $settings;
    }

    /**
     * Resolver lazy + memoized untuk opsi Chart of Accounts (maks. 1 query per render).
     */
    public function financeAccountOptionsResolver(): Closure
    {
        $options = null;

        return static function () use (&$options): array {
            if ($options === null) {
                $options = FinanceAccount::all()
                    ->mapWithKeys(fn (FinanceAccount $acc): array => [$acc->id => "{$acc->code} - {$acc->name}"])
                    ->toArray();
            }

            return $options;
        };
    }

    /**
     * Resolver lazy + memoized untuk opsi Role Spatie (maks. 1 query per render).
     */
    public function roleOptionsResolver(): Closure
    {
        $options = null;

        return static function () use (&$options): array {
            if ($options === null) {
                $options = Role::pluck('name', 'name')->toArray();
            }

            return $options;
        };
    }

    /**
     * Resolver lazy + memoized untuk opsi Pajak aktif (maks. 1 query per render).
     */
    public function taxOptionsResolver(): Closure
    {
        $options = null;

        return static function () use (&$options): array {
            if ($options === null) {
                try {
                    $options = Tax::active()
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(fn (Tax $tax): array => [$tax->id => "{$tax->name} ({$tax->formattedRate()})"])
                        ->toArray();
                } catch (\Throwable) {
                    $options = [];
                }
            }

            return $options;
        };
    }

    protected function resolveValidDefaultTaxId(): ?int
    {
        $raw = settingTenant('pos_default_tax_id');
        if ($raw === null || $raw === '') {
            return null;
        }

        $id = (int) $raw;

        try {
            return Tax::active()->whereKey($id)->exists() ? $id : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Validasi seluruh ID akun COA default dalam satu query batch.
     *
     * @param  array<string, int|null>  $fallbacks
     * @return array<string, int|null>
     */
    protected function resolveValidAccountIds(array $fallbacks): array
    {
        $candidates = [];
        foreach ($fallbacks as $key => $fallbackId) {
            $val = settingTenant($key);
            $candidates[$key] = $val !== null ? (int) $val : $fallbackId;
        }

        $uniqueIds = array_values(array_unique(array_filter(
            $candidates,
            static fn (?int $id): bool => $id !== null
        )));

        if ($uniqueIds === []) {
            return array_fill_keys(array_keys($fallbacks), null);
        }

        try {
            $existingLookup = array_flip(
                FinanceAccount::whereIn('id', $uniqueIds)->pluck('id')->all()
            );
        } catch (\Throwable) {
            return array_fill_keys(array_keys($fallbacks), null);
        }

        $resolved = [];
        foreach ($candidates as $key => $id) {
            $resolved[$key] = ($id !== null && isset($existingLookup[$id])) ? $id : null;
        }

        return $resolved;
    }
}
