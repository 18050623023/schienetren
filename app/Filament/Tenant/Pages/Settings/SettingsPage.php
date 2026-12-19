<?php

namespace App\Filament\Tenant\Pages\Settings;

use App\Filament\Search\Contracts\HasSearchableConfigurationSchema;
use App\Filament\Tenant\Pages\Settings\Actions\LoadTenantSettings;
use App\Filament\Tenant\Pages\Settings\Actions\ResolveAvailableFeatures;
use App\Filament\Tenant\Pages\Settings\Actions\SaveTenantSettings;
use App\Filament\Tenant\Pages\Settings\Forms\AccessAndLocationForm;
use App\Filament\Tenant\Pages\Settings\Forms\DocumentPrefixForm;
use App\Filament\Tenant\Pages\Settings\Forms\FeatureModuleForm;
use App\Filament\Tenant\Pages\Settings\Forms\FinanceAccountForm;
use App\Filament\Tenant\Pages\Settings\Forms\GeneralSettingsForm;
use App\Filament\Tenant\Pages\Settings\Forms\LandingPageForm;
use App\Filament\Tenant\Pages\Settings\Forms\ReceiptAndNotificationForm;
use App\Http\Middleware\SetLocale;
use BackedEnum;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class SettingsPage extends Page implements HasForms, HasSearchableConfigurationSchema
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'General Settings';

    public function getTitle(): string
    {
        return __('General Settings');
    }

    protected string $view = 'filament.tenant.pages.settings-page';

    public ?array $data = [];

    public function mount(): void
    {
        $featureLimits = $this->getAvailableFeatureLimits();
        $settings = (new LoadTenantSettings)->execute($featureLimits);

        $this->form->fill($settings);
    }

    public function getAvailableFeatureLimits(): Collection
    {
        return (new ResolveAvailableFeatures)->execute();
    }

    public function form(Schema $schema): Schema
    {
        $loader = new LoadTenantSettings;
        $featureLimits = $this->getAvailableFeatureLimits();

        $tabs = array_values(array_filter([
            GeneralSettingsForm::make(),
            LandingPageForm::make(),
            DocumentPrefixForm::make(),
            FinanceAccountForm::make($loader->financeAccountOptionsResolver()),
            AccessAndLocationForm::make($loader->roleOptionsResolver()),
            ReceiptAndNotificationForm::make($loader->taxOptionsResolver()),
            FeatureModuleForm::make($featureLimits),
        ]));

        return $schema
            ->components([
                Tabs::make(__('Tenant Settings'))
                    ->tabs($tabs)
                    ->persistTabInQueryString(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        (new SaveTenantSettings)->execute($this->form->getState());

        Notification::make()
            ->title(__('Settings saved successfully'))
            ->success()
            ->send();

        $this->redirect(SetLocale::sameOriginReferer(request(), static::getUrl()));
    }

    public static function canAccess(): bool
    {
        return Auth::user()?->hasRole(settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin'])) ?? false;
    }
}
