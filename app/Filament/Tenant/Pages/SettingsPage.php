<?php

namespace App\Filament\Tenant\Pages;

use App\Filament\Forms\Components\GeofenceMap;
use Filament\Pages\Page;

use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ColorPicker;
use App\Models\Tenant\Setting;
use Spatie\Permission\Models\Role;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use BackedEnum;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;

class SettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth; // 'heroicon-o-cog-6-tooth';
    protected static string|null $navigationLabel = 'Pengaturan Umum';

    protected string $view = 'filament.tenant.pages.settings-page';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'tenant_bypass_roles' => settingTenant('tenant_bypass_roles', ['owner']),
            'tenant_cs_roles' => settingTenant('tenant_cs_roles', ['customer_service']),
            'tenant_technical_roles' => settingTenant('tenant_technical_roles', ['technician']),
            'invoice_prefix' => settingTenant('invoice_prefix', 'INV-'),
            'color_primary' => settingTenant('color_primary', '#007bff'),
            'default_latitude' => settingTenant('default_latitude', '-7.258137'),
            'default_longitude' => settingTenant('default_longitude', '112.749306'),
            'brand_name' => settingTenant('brand_name', 'Schienetren'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                TextInput::make('brand_name')
                    ->label('Brand Name')
                    ->placeholder('Schienetren'),

                TextInput::make('invoice_prefix')
                    ->label('Prefix Kode Invoice')
                    ->placeholder('INV-'),

                ColorPicker::make('color_primary')
                    ->label('Warna Utama Website')
                    ->nullable(),
                Grid::make(2)
                    ->columnSpanFull()
                    ->schema([

                        Section::make('Role')
                            ->columns(2)
                            ->schema([
                                Select::make('tenant_bypass_roles')
                                    ->label('Role Pengecualian (Unlimited Access)')
                                    ->multiple()
                                    ->options(Role::pluck('name', 'name'))
                                    ->helperText('Role yang memiliki akses penuh untuk admin .'),

                                Select::make('tenant_cs_roles')
                                    ->label('Role Customer Service')
                                    ->multiple()
                                    ->options(Role::pluck('name', 'name'))
                                    ->helperText('Role untuk customer service .'),

                                Select::make('tenant_technical_roles')
                                    ->label('Role Technical Support')
                                    ->multiple()
                                    ->options(Role::pluck('name', 'name'))
                                    ->helperText('Role untuk teknisi .'),
                            ]),

                        Section::make('Default Location')
                            // ->columnSpanFull()
                            ->description('Set koordinat default untuk sistem absensi dan lokasi pusat.')
                            ->schema([
                                TextInput::make('default_latitude')
                                    ->label('Default Latitude')
                                    ->numeric()
                                    ->required(),
                                TextInput::make('default_longitude')
                                    ->label('Default Longitude')
                                    ->numeric()
                                    ->required(),
                                GeofenceMap::make('default_location_map')
                                    ->label('Pilih Lokasi di Peta')
                                    ->columnSpanFull()
                                    ->live()
                                    ->latitudeField('default_latitude')
                                    ->longitudeField('default_longitude')
                                    ->config(fn() => [
                                        'mode' => 'admin',
                                        'zoom' => 15,
                                        'height' =>200
                                    ])
                                    ->dehydrated(false), // kita tidak menyimpan field map ini sendiri ke db
                            ])->columns(2),
                    ]),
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

        Notification::make()
            ->title('Pengaturan berhasil disimpan')
            ->success()
            ->send();

        // Clear the cache
        app(\Illuminate\Contracts\Cache\Repository::class)->forget('settings_tenant_' . tenancy()->tenant->id);

        $this->redirect(request()->header('Referer'));
    }

    public static function canAccess(): bool
    {
        return Auth::user()->hasRole(settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']));
    }
}
