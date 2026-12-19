<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\CentralEditProfile;
use App\Filament\Portal\Pages\Auth\Register;
use App\Filament\Portal\Pages\PortalDashboard;
use App\Http\Middleware\SetLocale;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
// use Filament\Notifications\Livewire\Notifications;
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

class PortalPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {

        // Notifications::alignment(Alignment::Center);
        // Notifications::verticalAlignment(VerticalAlignment::Start);

        return $panel
            ->id('portal')
            ->path('portal')
            ->spa()
            ->brandName(fn (): string => settingCentral('brand_name') ?: config('app.name', 'Schienetren'))
            ->viteTheme('resources/css/filament/portal/theme.css')
            ->domain(config('tenancy.main_domain'))
            ->login()
            ->registration(Register::class)
            ->passwordReset()
            ->profile(CentralEditProfile::class)
            ->userMenuItems([
                'profile' => fn (Action $action) => $action->label(fn () => filament()->auth()->user()->name),
                ...SetLocale::userMenuItems(),
            ])
            ->colors(fn (): array => [
                'primary' => portal_primary_color(),
            ])
            ->globalSearch(false)
            ->discoverResources(in: app_path('Filament/Portal/Resources'), for: 'App\Filament\Portal\Resources')
            ->discoverPages(in: app_path('Filament/Portal/Pages'), for: 'App\Filament\Portal\Pages')
            ->pages([
                PortalDashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Portal/Widgets'), for: 'App\Filament\Portal\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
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
            ])
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn (): string => Blade::render('@include("filament.portal.components.wallet-topbar")')
            );
    }
}
