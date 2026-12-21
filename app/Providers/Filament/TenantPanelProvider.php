<?php

namespace App\Providers\Filament;

use App\Filament\Search\ConfigurationSearchIndex;
use App\Filament\Tenant\Pages\Auth\CustomEditProfile;
use App\Filament\Tenant\Pages\Dashboard\Dashboard as PagesDashboard;
use App\Filament\Tenant\Widgets\WelcomeTenantWidget;
use App\Http\Middleware\CheckAttendanceMiddleware;
use App\Http\Middleware\ScopeTenantSessions;
use App\Http\Middleware\SetLocale;
use Filament\Actions\Action;
use Filament\Enums\UserMenuPosition;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Notifications\Livewire\Notifications;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\VerticalAlignment;
use Filament\Support\Facades\FilamentAsset;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Relaticle\Flowforge\FlowforgePlugin;
// use Stancl\Tenancy\Middleware\ScopeSessions;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use YousefAman\ModalRepeater\ModalRepeaterPlugin;

class TenantPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {

        // FilamentAsset::register([
        //     Css::make('component-css', resource_path('resources/css/component.css')),
        // ]);

        Notifications::alignment(Alignment::Center);
        Notifications::verticalAlignment(VerticalAlignment::Start);

        return $panel
            ->id('tenant')
            ->path('admin')
            ->spa()
            // Kecualikan seluruh route print (nota, struk POS, laporan) agar tetap membuka full page normal
            ->spaUrlExceptions([
                '*/print',
                '*/print?*',
                '*/print/*',
            ])
            // ->domain('{tenant}.'.env('TENANCY_CENTRAL_DOMAIN'))
            ->authGuard('tenant')
            ->databaseNotifications()
            ->login()
            // ->userMenu(position: UserMenuPosition::Sidebar)
            ->brandName(fn() => settingTenant('brand_name', 'Schienetren'))
            ->brandLogo(fn() => tenant_brand_logo_url())
            ->brandLogoHeight('2.25rem')
            ->favicon(fn() => tenant_brand_logo_url())
            ->userMenuItems([
                'profile' => fn(Action $action) => $action->label(Auth::user()?->name),
                ...SetLocale::userMenuItems(),
            ])
            ->profile(CustomEditProfile::class, isSimple: false)
            // ->colors([
            //     'primary' => Color::Amber,
            // ])
            ->colors(fn(): array => [
                'primary' => tenant_primary_color() ?? Color::Amber,
            ])
            ->assets([
                // Css::make('component', resource_path('/css/component.css')),
                Js::make('geofence-map', resource_path('/js/geofence-map.js')),
                Js::make('html5-qrcode', resource_path('/js/html5-qrcode.min.js')),
                Js::make('qr-scanner', resource_path('/js/qr-scanner.js')),
            ])
            ->viteTheme('resources/css/filament/tenant/theme.css')
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('18rem')
            ->globalSearch(false)
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn(): string => tenancy()->initialized
                    ? view('filament.tenant.partials.pwa-head')->render()
                    : '',
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn(): string => tenancy()->initialized
                    ? view('filament.tenant.partials.pwa-install-button')->render()
                    : '',
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn() => Blade::render('@livewire(\'branch-switcher\')'), // Filament::renderComponent(BranchSwitcher::class),
            )
            // ->renderHook(
            //     PanelsRenderHook::SIDEBAR_NAV_START,
            //     // Hanya render search jika user punya akses halaman konfigurasi agar tidak menyisakan space kosong di sidebar
            //     fn(): string => app(ConfigurationSearchIndex::class)->hasAccessiblePages()
            //         ? Blade::render('@livewire(\'configuration-search\')')
            //         : '',
            // )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn(): string => Blade::render('<x-qr-scanner-modal />'),
            )
            ->discoverResources(in: app_path('Filament/Tenant/Resources'), for: 'App\Filament\Tenant\Resources')
            ->discoverPages(in: app_path('Filament/Tenant/Pages'), for: 'App\Filament\Tenant\Pages')
            ->pages([
                // Dashboard::class,
                PagesDashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Tenant/Widgets'), for: 'App\Filament\Tenant\Widgets')
            ->widgets([
                AccountWidget::class,
                WelcomeTenantWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                InitializeTenancyByDomain::class,
                PreventAccessFromCentralDomains::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                // ScopeSessions::class,
                ScopeTenantSessions::class,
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
                CheckAttendanceMiddleware::class,
            ])
            ->tenantMiddleware([
                InitializeTenancyByDomain::class,
                PreventAccessFromCentralDomains::class,
                // ScopeSessions::class,
                ScopeTenantSessions::class,
            ])
            ->plugin(ModalRepeaterPlugin::make())
            ->plugin(FlowforgePlugin::make());
        // ->plugin(
        // FilamentFullCalendarPlugin::make()
        //     // ->schedulerLicenseKey()
        //     ->selectable()
        // ->editable()
        // ->timezone('Asia/Jakarta')
        // ->locale('')
        // ->plugins()
        // ->config()
        // )

    }
}
