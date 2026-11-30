<?php

namespace App\Filament\Tenant\Pages\Settings\Forms;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;

class ReceiptAndNotificationForm
{
    public static function make(): Tab
    {
        return Tab::make('Nota & Notifikasi')
            ->icon(Heroicon::OutlinedPrinter)
            ->schema([
                Section::make('Struk Belanja Kasir (POS)')
                    ->description('Teks informasi dan catatan kaki pada cetakan struk kasir thermal.')
                    ->columns(1)
                    ->schema([
                        TextInput::make('pos_receipt_footer_title')
                            ->label('Judul Penutup Struk')
                            ->placeholder('Terima Kasih Atas Kunjungan Anda!'),
                        Textarea::make('pos_receipt_footer_notes')
                            ->label('Catatan Kaki Struk / Syarat Retur')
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
