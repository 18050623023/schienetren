<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Search\Contracts\HasSearchableConfigurationSchema;
use App\Http\Middleware\SetLocale;
use App\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;
use UnitEnum;

class SettingsPage extends Page implements HasForms, HasSearchableConfigurationSchema
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'General Settings';

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.admin.pages.settings-page';

    public static function getNavigationLabel(): string
    {
        return __('General Settings');
    }

    public function getTitle(): string
    {
        return __('General Settings');
    }

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'central_bypass_roles' => settingCentral('central_bypass_roles', ['super_admin']),
            'central_technical_roles' => settingCentral('central_technical_roles', ['technician']),
            'color_primary' => settingCentral('color_primary', '#007bff'),
            'admin_primary_color' => settingCentral('admin_primary_color', '#16a34a'),
            'portal_primary_color' => settingCentral('portal_primary_color', '#9333ea'),
            'brand_name' => settingCentral('brand_name', 'Schienetren Central'),
            'default_locale' => settingCentral('default_locale', config('app.locale', 'en')),
            'global_admin_fee' => settingCentral('global_admin_fee', '0'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                TextInput::make('brand_name')
                    ->label('Brand Name')
                    ->placeholder('Schienetren Central'),

                ColorPicker::make('color_primary')
                    ->label('Primary Website Color')
                    ->nullable(),

                ColorPicker::make('admin_primary_color')
                    ->label('Admin Panel Primary Color')
                    ->helperText(fn (): string => __('Primary theme & ambient glass color for the Admin panel.'))
                    ->nullable(),

                ColorPicker::make('portal_primary_color')
                    ->label('Portal Panel Primary Color')
                    ->helperText(fn (): string => __('Primary theme & ambient glass color for the Portal panel.'))
                    ->nullable(),

                Select::make('default_locale')
                    ->label('Default Language')
                    ->options(fn (): array => SetLocale::supportedLocales())
                    ->default(config('app.locale', 'en'))
                    ->required()
                    ->in(fn (): array => array_keys(SetLocale::supportedLocales()))
                    ->helperText(fn (): string => __('Default language for central panels (Admin & Portal).')),

                TextInput::make('global_admin_fee')
                    ->label('Global Admin Fee')
                    ->required()
                    ->numeric()
                    ->default(0.0)
                    ->prefix('Rp'),

                Select::make('central_bypass_roles')
                    ->label('Bypass Roles (Unlimited Access)')
                    ->multiple()
                    ->options(fn () => Role::pluck('name', 'name'))
                    ->helperText(fn (): string => __('Roles with full central admin access that can create and manage tenants without a subscription.')),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        settingCentral('default_locale', null, true);
        settingCentral('admin_primary_color', null, true);
        settingCentral('portal_primary_color', null, true);
        settingCentral('brand_name', null, true);

        Notification::make()
            ->title(__('Settings saved successfully'))
            ->success()
            ->send();

        $this->redirect(SetLocale::sameOriginReferer(request(), static::getUrl()));
    }

    public static function canAccess(): bool
    {
        return Auth::user()?->hasRole(settingCentral('central_bypass_roles', ['super_admin', 'owner', 'admin'])) ?? false;
    }
}
