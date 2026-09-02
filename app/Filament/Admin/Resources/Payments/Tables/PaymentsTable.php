<?php

namespace App\Filament\Admin\Resources\Payments\Tables;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference_number')
                    ->label('No. Referensi')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('Klien')
                    ->searchable(),
                TextColumn::make('paymentMethod.name')
                    ->label('Metode Pembayaran')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge(),
                TextColumn::make('amount')
                    ->label('Total Tagihan')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'success' => 'success',
                        'failed' => 'danger',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('paid_at')
                    ->label('Waktu Lunas')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('approvePayment')
                        ->label('Terima Pembayaran')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->visible(fn($record) => $record->status === 'pending')
                        ->action(function ($record) {
                            \App\Services\BillingService::approvePayment($record);

                            \Filament\Notifications\Notification::make()
                                ->title('Pembayaran Diterima')
                                ->success()
                                ->send();
                        }),

                    Action::make('rejectPayment')
                        ->label('Tolak Pembayaran')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Tolak Pembayaran')
                        ->modalDescription('Apakah Anda yakin ingin menolak pembayaran ini? Status tagihan akan di-set menjadi failed.')
                        ->visible(fn($record) => $record->status === 'pending')
                        ->action(function ($record) {
                            \App\Services\BillingService::rejectPayment($record);

                            \Filament\Notifications\Notification::make()
                                ->title('Pembayaran Ditolak')
                                ->danger()
                                ->send();
                        }),

                    Action::make('view_receipt')
                        ->label('Lihat Bukti Foto')
                        ->icon('heroicon-o-eye')
                        ->visible(function ($record) {
                            if (!$record->receipt_path) return false;
                            $ext = strtolower(pathinfo($record->receipt_path, PATHINFO_EXTENSION));
                            return in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif']);
                        })
                        ->modalContent(function ($record) {
                            if (!Storage::exists($record->receipt_path)) {
                                return new HtmlString('<p>File tidak ditemukan.</p>');
                            }
                            // ponytail: base64 avoids apache intercepting /storage/ route for private disk files
                            $mime = Storage::mimeType($record->receipt_path);
                            $base64 = base64_encode(Storage::get($record->receipt_path));
                            return new HtmlString('<img src="data:' . $mime . ';base64,' . $base64 . '" style="width: 100%; border-radius: 8px;" />');
                        })
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Tutup'),

                    Action::make('download_receipt')
                        ->label('Unduh File Bukti')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->visible(function ($record) {
                            if (!$record->receipt_path) return false;
                            $ext = strtolower(pathinfo($record->receipt_path, PATHINFO_EXTENSION));
                            return !in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif']);
                        })
                        ->action(function ($record) {
                            if (!Storage::exists($record->receipt_path)) {
                                \Filament\Notifications\Notification::make()->title('File tidak ditemukan')->danger()->send();
                                return;
                            }
                            return response()->download(Storage::path($record->receipt_path));
                        }),
                    EditAction::make()
                        ->visible(fn($record) => $record->status === 'pending'),
                    ViewAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
