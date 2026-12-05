<?php

namespace App\Filament\Tenant\Resources\Sales\Tables;

use App\Models\Tenant\Branch;
use App\Models\Tenant\PaymentMethod;
use App\Models\Tenant\Sale;
use App\Services\Pos\PosCheckoutService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class SalesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                $query->with(['discount', 'tax']);
                $currentBranchId = session('current_branch_id');
                if ($currentBranchId) {
                    $query->where('branch_id', $currentBranchId);
                }
            })
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Invoice No.')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable(),

                TextColumn::make('date')
                    ->label('Date & Time')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),

                TextColumn::make('branch.name')
                    ->label('Branch')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->visible(fn () => empty(session('current_branch_id'))),

                TextColumn::make('client.name')
                    ->label('Customer')
                    ->default(fn (): string => trim((string) settingTenant('default_client_name', 'Pelanggan Umum')) ?: 'Pelanggan Umum')
                    ->searchable(),

                TextColumn::make('cashier.name')
                    ->label('Cashier')
                    ->searchable(),

                TextColumn::make('discount_amount')
                    ->label('Discount')
                    ->money('IDR', locale: 'id')
                    ->description(fn (Sale $record): ?string => $record->discount?->name)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('tax_amount')
                    ->label('Tax')
                    ->money('IDR', locale: 'id')
                    ->description(fn (Sale $record): ?string => $record->tax ? "{$record->tax->name} ({$record->tax->formattedRate()})" : null)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('grand_total')
                    ->label('Transaction Total')
                    ->money('IDR', locale: 'id')
                    ->weight('bold')
                    ->sortable(),

                TextColumn::make('paymentMethod.name')
                    ->label('Payment Method')
                    ->badge()
                    ->default(fn (): string => __('Cash')),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'refunded' => 'warning',
                        'void' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'completed' => __('Completed'),
                        'refunded' => __('Refunded'),
                        'void' => __('Voided'),
                        default => ucfirst($state),
                    }),
            ])
            ->filters([
                SelectFilter::make('branch_id')
                    ->label('Branch')
                    ->options(Branch::all()->pluck('name', 'id'))
                    ->visible(fn () => empty(session('current_branch_id'))),

                SelectFilter::make('payment_method_id')
                    ->label('Payment Method')
                    ->options(PaymentMethod::where('is_active', true)->pluck('name', 'id')),

                SelectFilter::make('status')
                    ->label('Transaction Status')
                    ->options(fn (): array => [
                        'completed' => __('Completed'),
                        'void' => __('Voided'),
                        'refunded' => __('Refunded'),
                    ]),
            ])
            ->actions([
                Action::make('print')
                    ->label(fn (): string => __('Print Receipt'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('amber')
                    ->url(fn (Sale $record) => route('tenant.pos.sales.print', $record), shouldOpenInNewTab: true),

                Action::make('void')
                    ->label(fn (): string => __('Void Transaction'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(function (Sale $record) {
                        $user = Auth::user();
                        if (! $user || $record->status !== 'completed') {
                            return false;
                        }
                        $bypassRoles = settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']);

                        return $user->hasRole($bypassRoles) || $user->hasRole(['manager']);
                    })
                    ->requiresConfirmation()
                    ->modalHeading(fn (): string => __('Confirm POS Transaction Void'))
                    ->modalDescription(fn (): string => __('Are you sure you want to void this transaction? Item stock will be restored to the branch and a reversing stock movement will be created automatically.'))
                    ->form([
                        Textarea::make('reason')
                            ->label('Void Reason (Required)')
                            ->required()
                            ->placeholder(fn (): string => __('Example: Cashier input error / item returned by customer.')),
                    ])
                    ->action(function (Sale $record, array $data, PosCheckoutService $service) {
                        try {
                            $service->voidSale($record, $data['reason']);
                            Notification::make()
                                ->title(__('Transaction #:invoice has been voided and stock restored.', ['invoice' => $record->invoice_number]))
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title(__('Failed to void transaction: :message', ['message' => $e->getMessage()]))
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }
}
