<?php

namespace App\Filament\Tenant\Resources\StockTransfers\Tables;

use App\Filament\Tenant\Resources\StockTransfers\Actions\StockTransferActionStatus;
use App\Models\Tenant\StockTransferItem;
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
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class StockTransfersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                $currentBranchId = session('current_branch_id');
                if ($currentBranchId) {
                    $query->where(function ($q) use ($currentBranchId) {
                        $q->where('from_branch_id', $currentBranchId)
                            ->orWhere('to_branch_id', $currentBranchId);
                    });
                }
            })
            ->columns([
                TextColumn::make('code')
                    ->label('Transfer Number')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('date')
                    ->label('Date')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('fromBranch.name')
                    ->label('Origin')
                    ->searchable(),
                TextColumn::make('toBranch.name')
                    ->label('Destination')
                    ->searchable(),
                TextColumn::make('items_count')
                    ->label('Total Items')
                    ->counts('items'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => __('Draft'),
                        'in_transit' => __('In Transit'),
                        'partial_received' => __('Partially Received'),
                        'received' => __('Received'),
                        'canceled' => __('Canceled'),
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'in_transit' => 'info',
                        'received' => 'success',
                        'canceled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => __('Draft'),
                        'in_transit' => __('In Transit'),
                        'received' => __('Received'),
                        'canceled' => __('Canceled'),
                    ]),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                    ViewAction::make(),
                    EditAction::make()
                        ->visible(fn ($record) => $record->status === 'draft'),

                    // Custom Lifecycle Actions
                    Action::make('ship')
                        ->label(__('Ship Items'))
                        ->icon('heroicon-m-truck')
                        ->color('info')
                        ->requiresConfirmation()
                        ->visible(fn ($record) => $record->status === 'draft' && ($record->from_branch_id == session('current_branch_id') || Auth::user()?->hasRole(['admin', 'owner', 'super_admin'])))
                        ->action(function ($record) {
                            StockTransferActionStatus::shipAction($record);
                        }),

                    Action::make('receive')
                        ->label(__('Receive Items'))
                        ->icon('heroicon-m-check-circle')
                        ->color('success')
                        ->visible(fn ($record) => in_array($record->status, ['in_transit', 'partial_received']) && ($record->to_branch_id == session('current_branch_id') || Auth::user()?->hasRole(['admin', 'owner', 'super_admin'])))
                        ->fillForm(function ($record) {
                            $items = [];
                            foreach ($record->items as $item) {
                                $sisa = $item->qty_sent - $item->qty_received;
                                if ($sisa <= 0) {
                                    continue;
                                }

                                $serials = [];
                                if ($item->itemSerials->isNotEmpty()) {
                                    $serials = $item->itemSerials->filter(function ($serialRecord) {
                                        return $serialRecord->productSerial && $serialRecord->productSerial->status === 'transfered';
                                    })->pluck('product_serial_id')->map(fn ($id) => (string) $id)->toArray();
                                }
                                $items[] = [
                                    'item_id' => $item->id,
                                    'product_name' => trim(($item->productVariant?->product?->brand?->name ?? '').' '.($item->productVariant?->product?->name ?? '').' '.($item->productVariant?->name ?? '')),
                                    'qty_sent' => $item->qty_sent,
                                    'qty_already_received' => $item->qty_received,
                                    'qty_received' => $sisa,
                                    'has_sn' => (bool) $item->product?->has_sn,
                                    'received_serials' => $serials,
                                ];
                            }

                            return ['received_items' => $items];
                        })
                        ->schema([
                            Repeater::make('received_items')
                                ->label('Verify Received Items')
                                ->addable(false)
                                ->deletable(false)
                                ->columns(5)
                                ->schema([
                                    Hidden::make('item_id'),
                                    Hidden::make('has_sn'),
                                    TextInput::make('product_name')
                                        ->label('Product')
                                        ->disabled()
                                        ->columnSpan(2),
                                    TextInput::make('qty_sent')
                                        ->label('Total Sent')
                                        ->disabled()
                                        ->columnSpan(1),
                                    TextInput::make('qty_already_received')
                                        ->label('Already Received')
                                        ->disabled()
                                        ->columnSpan(1),
                                    TextInput::make('qty_received')
                                        ->label('Receive Now')
                                        ->numeric()
                                        ->required()
                                        ->readOnly(fn ($get) => filter_var($get('has_sn'), FILTER_VALIDATE_BOOLEAN))
                                        ->maxValue(fn ($get) => $get('qty_sent') - $get('qty_already_received'))
                                        ->minValue(0)
                                        ->columnSpan(1),
                                    CheckboxList::make('received_serials')
                                        ->label('Select Newly Arrived Serial Numbers')
                                        ->options(function ($get) {
                                            $item = StockTransferItem::with('itemSerials.productSerial')->find($get('item_id'));
                                            if (! $item || ! $item->itemSerials) {
                                                return [];
                                            }

                                            return $item->itemSerials->filter(function ($serialRecord) {
                                                return $serialRecord->productSerial && $serialRecord->productSerial->status === 'transfered';
                                            })->mapWithKeys(function ($serialRecord) {
                                                return [$serialRecord->productSerial->id => $serialRecord->productSerial->serial_number];
                                            })->toArray();
                                        })
                                        ->visible(fn ($get) => filter_var($get('has_sn'), FILTER_VALIDATE_BOOLEAN))
                                        ->live()
                                        ->afterStateUpdated(function ($state, Set $set) {
                                            $set('qty_received', count($state));
                                        })
                                        ->columnSpanFull()
                                        ->columns(3),
                                ]),
                        ])
                        ->action(function (array $data, $record) {
                            Log::info('Receive Action Data: ', $data);
                            StockTransferActionStatus::receiveAction($record, $data['received_items']);
                        }),

                    Action::make('mark_lost_in_transit')
                        ->label(__('Close & Mark Lost in Transit'))
                        ->icon('heroicon-m-exclamation-triangle')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading(__('Close Transfer & Mark Remaining Serials as Lost in Transit'))
                        ->modalDescription(__('Remaining unreceived serial numbers (status: transfered) will be marked as lost_in_transit without adding stock to the destination branch.'))
                        ->schema([
                            Textarea::make('loss_note')
                                ->label(__('Notes'))
                                ->rows(2),
                        ])
                        ->visible(fn ($record) => in_array($record->status, ['in_transit', 'partial_received'], true) && Auth::user()?->hasRole(['admin', 'owner', 'super_admin']))
                        ->action(function ($record, array $data) {
                            StockTransferActionStatus::markLostInTransitAction($record, $data['loss_note'] ?? null);
                        }),

                    Action::make('cancel')
                        ->label(__('Cancel'))
                        ->icon('heroicon-m-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn ($record) => in_array($record->status, ['draft', 'in_transit']) && ($record->from_branch_id == session('current_branch_id') || Auth::user()?->hasRole(['admin', 'owner', 'super_admin'])))
                        ->action(function ($record) {
                            $record->update([
                                'status' => 'canceled',
                                'canceled_by' => Auth::id(),
                                'canceled_at' => now(),
                            ]);
                        }),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
