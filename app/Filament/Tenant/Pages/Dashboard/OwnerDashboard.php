<?php

namespace App\Filament\Tenant\Pages\Dashboard;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Widgets\DailyOperationsWidget;
use App\Filament\Tenant\Widgets\Owner\OwnerFinancialOverviewWidget;
use App\Filament\Tenant\Widgets\Owner\OwnerRecentRepairsWidget;
use App\Filament\Tenant\Widgets\Owner\OwnerRepairStatusChartWidget;
use App\Filament\Tenant\Widgets\Owner\OwnerRevenueChartWidget;
use App\Filament\Tenant\Widgets\Retail\RetailFinancialOverviewWidget;
use App\Filament\Tenant\Widgets\Retail\RetailRecentSalesWidget;
use App\Filament\Tenant\Widgets\WelcomeTenantWidget;
use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\AccountWidget;
use Illuminate\Support\Facades\Auth;

/**
 * ============================================================================
 * HALAMAN: DASHBOARD OWNER
 * ============================================================================
 * Rute: /admin/owner
 * Hak Akses: Khusus role 'owner' atau bypass role tenant.
 *
 * Halaman ini merangkum seluruh metrik bisnis utama:
 * 1. Header Widgets: Kartu ucapan selamat datang & profil akun
 * 2. Operasional Harian: DailyOperationsWidget (servis masuk, proses, siap diambil)
 * 3. Ringkasan Finansial: OwnerFinancialOverviewWidget (omset, piutang, klien)
 * 4. Analitik Grafik:
 *    - OwnerRevenueChartWidget (Tren pendapatan kas riil 12 bulan / 30 hari / 7 hari)
 *    - OwnerRepairStatusChartWidget (Donut komposisi status servis aktif)
 * 5. Tabel Aktivitas: OwnerRecentRepairsWidget (5 servis masuk terbaru)
 */
class OwnerDashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-home';

    protected static string $routePath = 'owner';

    protected static ?string $navigationLabel = 'Dashboard';

    public function getTitle(): string
    {
        return __('Owner Dashboard');
    }

    /**
     * Membatasi akses hanya untuk pengguna dengan role Owner / Super Admin Tenant.
     */
    public static function canAccess(): bool
    {
        if (! tenant_has_service_module()) {
            return false;
        }

        return Auth::user()?->hasRole(settingTenant('tenant_bypass_roles', ['owner'])) ?? false;
    }

    /**
     * Grid Layout 12 Kolom untuk Dashboard.
     * Memungkinkan penataan widget secara fleksibel dan berdampingan di layar besar (lg).
     */
    public function getColumns(): int|array
    {
        return [
            'default' => 1,
            'lg' => 12,
        ];
    }

    /**
     * Widget Bagian Header (Paling Atas).
     */
    protected function getHeaderWidgets(): array
    {
        return [
            WelcomeTenantWidget::class,
            AccountWidget::class,
        ];
    }

    /**
     * Daftar Widget Utama Dashboard Owner (Area Grid Konten).
     */
    public function getWidgets(): array
    {
        $widgets = [
            // Operasional Harian Toko
            DailyOperationsWidget::class,

            // KPI Keuangan, Piutang & Pertumbuhan Klien (Subfolder Widgets/Owner)
            OwnerFinancialOverviewWidget::class,

            // Grafik Tren Pendapatan (Span 8 Kolom di desktop)
            OwnerRevenueChartWidget::class,

            // Grafik Donut Komposisi Status Unit (Span 4 Kolom di desktop)
            OwnerRepairStatusChartWidget::class,

            // Tabel 5 Servis Masuk Terbaru (Full Width)
            OwnerRecentRepairsWidget::class,
        ];

        // Mode Hybrid (Servis + POS aktif): sisipkan 2 widget POS inti secara minimalis
        if (tenant()?->hasFeatureCode(TenantFeature::POS)) {
            $widgets[] = RetailFinancialOverviewWidget::class;
            $widgets[] = RetailRecentSalesWidget::class;
        }

        return $widgets;
    }
}
