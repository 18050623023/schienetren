<?php

namespace App\Filament\Tenant\Resources\PurchaseOrders\Tables;

use App\Filament\Tenant\Resources\PurchaseOrders\Actions\PaySupplierDebtAction;
use App\Filament\Tenant\Resources\PurchaseOrders\Actions\PurchaseOrderActionStatus;
use App\Filament\Tenant\Resources\PurchaseOrders\Actions\UploadSupplierInvoiceAction;
use App\Models\Tenant\PurchaseOrder;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Vinkla\Hashids\Facades\Hashids;

class PurchaseOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('PO Code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->searchable(),
                TextColumn::make('branch.name')
                    ->label('Branch')
                    ->searchable(),
                TextColumn::make('total')
                    ->label('PO Total')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),
                TextColumn::make('paid_amount')
                    ->label('Paid Amount')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('remaining_amount')
                    ->label('Remaining Debt')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->badge()
                    ->color(fn ($state): string => (float) $state > 0 ? 'danger' : 'success')
                    ->sortable(),
                TextColumn::make('payment_method')
                    ->label('Method')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'cash' => __('Cash'),
                        'transfer' => __('Transfer'),
                        'credit' => __('Credit'),
                        default => ucfirst((string) $state),
                    })
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        // 'draft' => 'gray',
                        'confirmed' => 'success',
                        'canceled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => __('Draft'),
                        'confirmed' => __('Confirmed'),
                        'partially' => __('Partially Received'),
                        'completed' => __('Completed'),
                        'canceled' => __('Canceled'),
                        default => ucfirst($state),
                    }),
                TextColumn::make('created_at')
                    ->label('Created at')
                    ->date(),
                TextColumn::make('attachment')
                    ->label('Invoice')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? __('Available') : '-')
                    ->color(fn ($state) => $state ? 'success' : 'gray')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
                //
            ])
            ->recordActions([
                ActionGroup::make([
                    PaySupplierDebtAction::configure(Action::make('pay_debt')),
                    UploadSupplierInvoiceAction::configure(Action::make('upload_invoice')),

                    Action::make('receive')
                        ->label(__('Goods Receipt'))
                        ->icon('heroicon-o-truck')
                        ->color('warning')
                        ->visible(fn ($record) => in_array($record->status, ['confirmed', 'partially']))
                        ->url(fn ($record) => route('filament.tenant.resources.goods-receipts.create', [
                            'poid' => Hashids::encode($record->id),
                        ])),

                    Action::make('Confirm')
                        ->label(__('Confirm'))
                        ->icon('heroicon-s-arrow-up-on-square-stack')
                        ->color('success')
                        ->visible(fn ($record) => in_array($record->status, ['draft']))
                        ->requiresConfirmation()
                        ->modalHeading(__('Confirm Purchase Order'))
                        ->modalDescription(fn () => new HtmlString(
                            __('Are you sure you want to confirm this Purchase Order?').'<br>'.
                            __('The purchase order cannot be modified after confirmation. Please make sure all details are correct.')
                        ))
                        ->action(fn (PurchaseOrder $record) => PurchaseOrderActionStatus::confirmAction($record)
                        ),

                    Action::make('Cancel')
                        ->label(__('Cancel'))
                        ->icon('heroicon-s-arrow-down-on-square-stack')
                        ->color('danger')
                        ->visible(fn ($record) => in_array($record->status, ['draft']))
                        ->requiresConfirmation()
                        ->modalHeading(__('Cancel Purchase Order'))
                        ->modalDescription(fn () => new HtmlString(
                            __('Are you sure you want to cancel this Purchase Order?').'<br>'.
                            __('The purchase order cannot be modified after cancellation. Please make sure all details are correct.')
                        ))
                        ->action(fn (PurchaseOrder $record) => PurchaseOrderActionStatus::cancelAction($record)
                        ),

                    ViewAction::make()
                        ->icon('heroicon-s-eye')
                        ->label(__('View')),

                    EditAction::make()
                        ->visible(fn ($record) => in_array($record->status, ['draft'])),

                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
