<?php

namespace App\Filament\Tenant\Resources\GoodsReceipts\Tables;

use App\Filament\Tenant\Resources\GoodsReceipts\Actions\GoodsReceiptActionStatus;
use App\Models\Tenant\GoodsReceipts;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class GoodsReceiptsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('purchaseOrder.code')
                    ->label('PO Code')
                    ->searchable(),
                TextColumn::make('purchaseOrder.supplier.name')
                    ->label('Supplier')
                    ->searchable(),
                TextColumn::make('purchaseOrder.branch.name')
                    ->label('Branch')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'posted' => 'success',
                        'canceled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => __('Draft'),
                        'posted' => __('Posted'),
                        'canceled' => __('Canceled'),
                        default => ucfirst($state),
                    }),
                TextColumn::make('attachment')
                    ->label('Delivery Note')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? __('Available') : '-')
                    ->color(fn ($state) => $state ? 'success' : 'gray')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('post')
                        ->label(__('Post / Confirm Receipt'))
                        ->icon('heroicon-s-arrow-up-on-square-stack')
                        ->color('success')
                        ->visible(fn ($record) => in_array($record->status, ['draft']))
                        ->requiresConfirmation()
                        ->modalHeading(__('Post Goods Receipt'))
                        ->modalDescription(fn () => new HtmlString(
                            __('Are you sure you want to post this Goods Receipt?').'<br>'.
                            __('The goods receipt cannot be modified after confirmation as it will affect stock. Please make sure all details are correct.')
                        ))
                        ->action(fn (GoodsReceipts $record) => GoodsReceiptActionStatus::confirmAction($record)
                        ),

                    Action::make('Cancel')
                        ->label(__('Cancel'))
                        ->icon('heroicon-s-arrow-down-on-square-stack')
                        ->color('danger')
                        ->visible(fn ($record) => in_array($record->status, ['draft']))
                        ->requiresConfirmation()
                        ->modalHeading(__('Cancel Goods Receipt'))
                        ->modalDescription(fn () => new HtmlString(
                            __('Are you sure you want to cancel this Goods Receipt?').'<br>'.
                            __('The goods receipt cannot be modified after cancellation. Please make sure all details are correct.')
                        ))
                        ->action(fn (GoodsReceipts $record) => GoodsReceiptActionStatus::cancelAction($record)
                        ),

                    ViewAction::make(),

                    EditAction::make()
                        ->visible(fn ($record) => in_array($record->status, ['draft'])),

                    DeleteAction::make()
                        ->visible(fn ($record) => in_array($record->status, ['canceled'])),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
