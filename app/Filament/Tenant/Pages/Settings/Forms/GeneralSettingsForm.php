<?php

namespace App\Filament\Tenant\Pages\Settings\Forms;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;

class GeneralSettingsForm
{
    public static function make(): Tab
    {
        return Tab::make('Umum')
            ->icon(Heroicon::OutlinedBuildingStorefront)
            ->schema([
                Section::make('Identitas Brand & Tampilan')
                    ->description('Konfigurasi nama toko, logo brand, dan warna tema tenant.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('brand_name')
                            ->label('Brand Name')
                            ->placeholder('Schienetren'),

                        ColorPicker::make('color_primary')
                            ->label('Warna Utama Tenant')
                            ->helperText('Otomatis diterapkan ke warna utama panel admin, halaman depan toko, dan halaman cek status.')
                            ->nullable(),

                        FileUpload::make('brand_logo')
                            ->label('Logo Brand / Toko')
                            ->image()
                            ->disk('public')
                            ->directory('images/branding')
                            ->visibility('public')
                            ->maxSize(2048)
                            ->imagePreviewHeight('80')
                            ->helperText('Format PNG, JPG, atau WebP (maks. 2 MB). Diterapkan ke panel admin, favicon, halaman depan toko, cek status, dan nota.')
                            ->columnSpanFull()
                            ->getUploadedFileNameForStorageUsing(fn ($file) => 'Logo.' . $file->getClientOriginalExtension())
                            ->nullable(),
                    ]),

                Section::make('Halaman Depan Toko (Homepage)')
                    ->description('Opsional — kustomisasi mode tampilan, teks pengenalan, kontak WhatsApp utama, dan jam operasional yang tampil di halaman publik toko Anda.')
                    ->columns(2)
                    ->schema([
                        Select::make('store_mode')
                            ->label('Mode Toko / Jenis Bisnis')
                            ->options([
                                'service' => 'Jasa Servis & Toko (Reparasi)',
                                'retail' => 'Toko Ritel / Non-Reparasi (Produk & Kasir)',
                            ])
                            ->default(fn (): string => tenant_store_mode())
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Jenis bisnis ditentukan dari Central Panel dan bersifat permanen (read-only).')
                            ->columnSpanFull(),

                        TextInput::make('store_tagline')
                            ->label('Tagline Singkat')
                            ->placeholder('Solusi Servis Profesional & Sparepart Terpercaya')
                            ->maxLength(120),

                        TextInput::make('store_operating_hours')
                            ->label('Jam Operasional')
                            ->placeholder('Senin - Sabtu, 09.00 - 18.00 WIB')
                            ->maxLength(100),

                        TextInput::make('store_whatsapp')
                            ->label('Nomor WhatsApp Utama')
                            ->tel()
                            ->prefix('+62')
                            ->placeholder('81234567890')
                            ->helperText('Jika dikosongkan, otomatis menggunakan nomor telepon cabang aktif pertama.'),

                        Textarea::make('store_description')
                            ->label('Deskripsi Singkat Toko')
                            ->rows(3)
                            ->columnSpanFull()
                            ->placeholder('Layanan perbaikan perangkat cepat, transparan, bergaransi resmi, serta penyediaan sparepart berkualitas untuk kebutuhan Anda.'),
                    ]),
            ]);
    }
}
