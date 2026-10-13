<?php

namespace App\Filament\Tenant\Pages;

use App\Filament\Forms\Components\GeofenceMap;
use Filament\Pages\Page;

use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Toggle;
use App\Models\Tenant\Setting;
use App\Models\Tenant\FeatureLimit;
use App\Models\Tenant\FeatureToggle;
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
use Illuminate\Support\Str;

class SettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth; // 'heroicon-o-cog-6-tooth';
    protected static string|null $navigationLabel = 'Pengaturan Umum';

    protected string $view = 'filament.tenant.pages.settings-page';

    public ?array $data = [];

    public function mount(): void
    {
        $settings = [
            'tenant_bypass_roles' => settingTenant('tenant_bypass_roles', ['owner']),
            'tenant_cs_roles' => settingTenant('tenant_cs_roles', ['customer_service']),
            'tenant_technical_roles' => settingTenant('tenant_technical_roles', ['technician']),
            'invoice_prefix' => settingTenant('invoice_prefix', 'INV'),
            'repair_prefix' => settingTenant('repair_prefix', 'REP'),
            'po_prefix' => settingTenant('po_prefix', 'PO'),
            'goods_receipt_prefix' => settingTenant('goods_receipt_prefix', 'GR'),
            'stock_transfer_prefix' => settingTenant('stock_transfer_prefix', 'TRF'),
            'journal_prefix' => settingTenant('journal_prefix', 'JRN'),
            'color_primary' => settingTenant('color_primary', '#007bff'),
            'default_latitude' => settingTenant('default_latitude', '-7.258137'),
            'default_longitude' => settingTenant('default_longitude', '112.749306'),
            'brand_name' => settingTenant('brand_name', 'Schienetren'),
            'default_client_name' => settingTenant('default_client_name', 'Pelanggan Umum'),
        ];

        // Ambil semua lisensi fitur (limit & boolean) yang di-push dari pusat
        $featureLimits = FeatureLimit::all();
        // Ambil status on/off tenant dari tabel toggles
        $featureToggles = FeatureToggle::pluck('is_enabled', 'feature_code')->toArray();

        foreach ($featureLimits as $limit) {
            // Jika ada di toggles, pakai nilai tersebut. Jika belum ada, default true.
            $settings['feature_toggle_' . $limit->feature_code] = $featureToggles[$limit->feature_code] ?? true;
        }

        $this->form->fill($settings);
    }

    public function form(Schema $schema): Schema
    {
        $featureLimits = FeatureLimit::all();
        $featureToggleComponents = [];

        foreach ($featureLimits as $limit) {
            $label = Str::title(str_replace('_', ' ', $limit->feature_code));
            // Tambahkan keterangan limit di label jika dia tipe limit
            if ($limit->feature_type === 'limit' && $limit->max_value) {
                $label .= " (Max: {$limit->max_value})";
            }

            $featureToggleComponents[] = Toggle::make('feature_toggle_' . $limit->feature_code)
                ->label($label);
        }

        $schemaComponents = [
            TextInput::make('brand_name')
                ->label('Brand Name')
                ->placeholder('Schienetren'),

            TextInput::make('default_client_name')
                ->label('Nama Klien Default')
                ->placeholder('Pelanggan Umum')
                ->hidden(fn() => tenant()->hasFeatureCode(\App\Enums\TenantFeature::CLIENT))
                ->helperText('Nama pelanggan otomatis saat fitur Klien dinonaktifkan.'),

            ColorPicker::make('color_primary')
                ->label('Warna Utama Website')
                ->nullable(),

            Section::make('Prefix Penomoran Dokumen')
                ->collapsible()
                ->description('Format awalan kode otomatis untuk penomoran dokumen dan transaksi.')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('invoice_prefix')
                        ->label('Prefix Invoice')
                        ->placeholder('INV')
                        ->helperText('Contoh: INV -> INV-CABANG-000001'),
                    TextInput::make('repair_prefix')
                        ->label('Prefix Servis / Repair')
                        ->placeholder('REP')
                        ->helperText('Contoh: REP -> REP-CABANG-000001'),
                    TextInput::make('po_prefix')
                        ->label('Prefix Purchase Order (PO)')
                        ->placeholder('PO')
                        ->helperText('Contoh: PO -> PO-20261013-XXXX'),
                    TextInput::make('goods_receipt_prefix')
                        ->label('Prefix Penerimaan Barang (GR)')
                        ->placeholder('GR')
                        ->helperText('Contoh: GR -> GR-20261013-XXXX'),
                    TextInput::make('stock_transfer_prefix')
                        ->label('Prefix Mutasi Stok (TRF)')
                        ->placeholder('TRF')
                        ->helperText('Contoh: TRF -> TRF-202610-XXXX'),
                    TextInput::make('journal_prefix')
                        ->label('Prefix Jurnal Akuntansi (JRN)')
                        ->placeholder('JRN')
                        ->helperText('Contoh: JRN -> JRN-202610-0001'),
                ]),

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
        ];

        if (count($featureToggleComponents) > 0) {
            $schemaComponents[] = Section::make('Feature Configuration')
                ->description('Aktifkan atau nonaktifkan modul/fitur yang ingin digunakan oleh cabang ini.')
                ->schema($featureToggleComponents)
                ->columns(3)
                ->columnSpanFull();
        }

        return $schema
            ->columns(3)
            ->components($schemaComponents)
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach ($data as $key => $value) {
            if (str_starts_with($key, 'feature_toggle_')) {
                $featureCode = str_replace('feature_toggle_', '', $key);
                
                // Simpan state on/off tenant secara mandiri
                FeatureToggle::updateOrCreate(
                    ['feature_code' => $featureCode],
                    ['is_enabled' => $value]
                );
            } else {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value]
                );
            }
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
