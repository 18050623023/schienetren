<?php

namespace App\Filament\Tenant\Pages\Settings\Forms;

use App\Enums\TenantFeature;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;

class ReceiptAndNotificationForm
{
    public static function make(?Closure $taxOptions = null): Tab
    {
        return Tab::make('Nota & Notifikasi')
            ->icon(Heroicon::OutlinedPrinter)
            ->visible(fn (): bool => tenant_has_service_module() || (tenant()?->hasFeatureCode(TenantFeature::POS) ?? false))
            ->schema([
                Section::make('Struk Belanja Kasir (POS)')
                    ->description('Pengaturan pelanggan walk-in default, pajak default POS, serta teks pada cetakan struk kasir thermal.')
                    ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::POS) ?? false)
                    ->columns(2)
                    ->schema([
                        TextInput::make('default_client_name')
                            ->label('Nama Pelanggan Umum (Walk-in)')
                            ->placeholder('Pelanggan Umum')
                            ->maxLength(120)
                            ->helperText('Nama pelanggan default untuk transaksi POS tanpa pemilihan pelanggan khusus (otomatis dihubungkan ke data Client default).'),
                        Select::make('pos_default_tax_id')
                            ->label('Pajak Default Kasir (POS)')
                            ->options($taxOptions ?? fn (): array => [])
                            ->searchable()
                            ->nullable()
                            ->placeholder('Tanpa Pajak Default')
                            ->helperText('Jika dipilih, tarif pajak ini otomatis terpilih saat kasir membuka halaman POS.'),
                        TextInput::make('pos_receipt_footer_title')
                            ->label('Judul Penutup Struk')
                            ->columnSpanFull()
                            ->placeholder('Terima Kasih Atas Kunjungan Anda!'),
                        Textarea::make('pos_receipt_footer_notes')
                            ->label('Catatan Kaki Struk / Syarat Retur')
                            ->columnSpanFull()
                            ->rows(2)
                            ->placeholder('Barang yang sudah dibeli dapat ditukar jika bergaransi resmi sesuai ketentuan toko.'),
                    ]),

                Section::make('Nota Pengambilan & Garansi Servis')
                    ->description('Format syarat & ketentuan klaim garansi pada cetak nota pengambilan unit servis.')
                    ->visible(fn (): bool => tenant_has_service_module())
                    ->columns(2)
                    ->schema([
                        TextInput::make('repair_uncollected_days_limit')
                            ->label('Batas Maksimal Pengambilan Unit (Hari)')
                            ->numeric()
                            ->default(30)
                            ->helperText('Batas waktu hari setelah unit selesai diperbaiki sebelum di luar tanggung jawab toko.'),
                        Textarea::make('repair_terms_and_conditions')
                            ->label('Klausul Syarat & Ketentuan Servis')
                            ->columnSpanFull()
                            ->rows(4)
                            ->helperText('Poin-poin aturan garansi dan pengambilan yang tercetak di bagian bawah nota.'),
                    ]),

                Section::make('Template WhatsApp Pengingat Tagihan')
                    ->description('Format template pesan otomatis saat staf mengirim tagihan piutang via WA.')
                    ->visible(fn (): bool => tenant_has_service_module())
                    ->schema([
                        Textarea::make('repair_whatsapp_reminder_template')
                            ->label('Pesan WhatsApp')
                            ->rows(4)
                            ->helperText('Variabel yang didukung: {customer_name}, {brand_name}, {ticket_code}, {amount}, {due_date}'),
                    ]),
            ]);
    }
}
