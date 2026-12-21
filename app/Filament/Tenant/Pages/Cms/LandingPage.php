<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Pages\Cms;

use App\Filament\Search\Contracts\HasSearchableConfigurationSchema;
use App\Filament\Tenant\Pages\Cms\Forms\LandingPageForm;
use App\Http\Middleware\SetLocale;
use App\Services\Cms\LandingSettingsService;
use App\Services\Cms\LandingTemplateResolver;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Halaman pengaturan konten Landing Page publik pada grup navigasi CMS tenant.
 * Hanya dapat diakses oleh role admin/owner/bypass pada tenant yang memiliki fitur CUSTOM_LANDING_PAGE.
 */
class LandingPage extends Page implements HasForms, HasSearchableConfigurationSchema
{
    use InteractsWithForms;

    protected static string|UnitEnum|null $navigationGroup = 'CMS';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'cms/landing-page';

    protected string $view = 'filament.tenant.pages.settings-page';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function getNavigationLabel(): string|Htmlable
    {
        return __('Landing Page');
    }

    public function getTitle(): string
    {
        return __('Landing Page');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('previewLanding')
                ->label(__('View Public Site'))
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): string => url('/'), shouldOpenInNewTab: true),
        ];
    }

    public function mount(LandingSettingsService $settingsService): void
    {
        $this->form->fill($settingsService->loadForForm());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components(LandingPageForm::components())
            ->statePath('data');
    }

    public function save(LandingSettingsService $settingsService): void
    {
        $settingsService->save($this->form->getState());

        Notification::make()
            ->title(__('Settings saved successfully'))
            ->success()
            ->send();

        $this->redirect(SetLocale::sameOriginReferer(request(), static::getUrl()));
    }

    public static function canAccess(): bool
    {
        if (! LandingTemplateResolver::canCustomizeLandingPage()) {
            return false;
        }

        return Auth::user()?->hasRole(settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin'])) ?? false;
    }
}
