<?php

namespace App\Filament\Tenant\Resources\Repairs\RepairWarrantyClaims\Tables;

use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RepairWarrantyClaimsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('repairItemWarranty.repairItem.repairDevice.repair.code')
                    ->label('Repair Code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('repairItemWarranty.repairItem.productVariant.name')
                    ->label('Product / Service')
                    ->state(function ($record) {
                        $productName = $record->repairItemWarranty->repairItem->productVariant->product->name ?? '';
                        $variantName = $record->repairItemWarranty->repairItem->productVariant->name ?? '';

                        return trim($productName.' '.$variantName);
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('claim_date')
                    ->label('Claim Date')
                    ->date()
                    ->sortable(),
                TextColumn::make('problems')
                    ->label('Complaint')
                    ->limit(50)
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(function ($record) {
                        if ($record->refund_payment_id) {
                            return __('Returned & Refunded');
                        }

                        return match ($record->status) {
                            'pending' => __('Pending'),
                            'in_progress' => __('In Progress'),
                            'completed' => __('Completed'),
                            'rejected' => __('Rejected'),
                            default => $record->status,
                        };
                    })
                    ->color(function ($record): string {
                        if ($record->refund_payment_id) {
                            return 'danger';
                        }

                        return match ($record->status) {
                            'pending' => 'warning',
                            'in_progress' => 'info',
                            'completed' => 'success',
                            'rejected' => 'danger',
                            default => 'gray',
                        };
                    }),
                TextColumn::make('refund_amount')
                    ->label('Refund')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('handledBy.name')
                    ->label('Handled By')
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(fn (): array => [
                        'pending' => __('Pending'),
                        'in_progress' => __('In Progress'),
                        'completed' => __('Completed'),
                        'rejected' => __('Rejected'),
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
