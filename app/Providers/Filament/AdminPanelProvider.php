<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Pages\Dashboard as PagesDashboard;
use App\Filament\Admin\Widgets\UserRoleWidget;
use App\Filament\Pages\Auth\CentralEditProfile;
use App\Filament\Search\ConfigurationSearchIndex;
use App\Http\Middleware\SetLocale;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Notifications\Livewire\Notifications;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\VerticalAlignment;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {

        Notifications::alignment(Alignment::Center);
        Notifications::verticalAlignment(VerticalAlignment::Start);

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->spa()
            ->brandName(fn (): string => settingCentral('brand_name') ?: config('app.name', 'Schienetren'))
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->domain(config('tenancy.main_domain'))
            ->login()
            ->profile(CentralEditProfile::class)
            ->userMenuItems([
                'profile' => fn (Action $action) => $action->label(fn () => filament()->auth()->user()->name),
                ...SetLocale::userMenuItems(),
            ])
            // ->registration() // Dinonaktifkan untuk keamanan (admin central dibuat via CLI / seeder)
            ->colors(fn (): array => [
                'primary' => admin_primary_color(),
            ])
            ->globalSearch(false)
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_START,
                // Hanya render search jika user punya akses halaman konfigurasi agar tidak menyisakan space kosong di sidebar
                fn (): string => app(ConfigurationSearchIndex::class)->hasAccessiblePages()
                    ? Blade::render('@livewire(\'configuration-search\')')
                    : '',
            )
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\Filament\Admin\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\Filament\Admin\Pages')
            ->pages([
                // Dashboard::class,
                // PagesDashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\Filament\Admin\Widgets')
            ->widgets([
                AccountWidget::class,
                // FilamentInfoWidget::class,
                UserRoleWidget::class,
            ])
            ->middleware([

                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                SetLocale::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);

        // ->topbar(false)
    }
}
