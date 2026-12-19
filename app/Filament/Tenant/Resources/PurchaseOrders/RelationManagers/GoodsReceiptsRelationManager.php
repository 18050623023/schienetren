<?php

namespace App\Filament\Tenant\Resources\PurchaseOrders\RelationManagers;

use App\Enums\TenantFeature;
use Filament\Actions\ViewAction;
use Filament\Forms;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class GoodsReceiptsRelationManager extends RelationManager
{
    protected static string $relationship = 'goodsReceipts';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Goods Receipts');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return tenant()->hasFeatureCode(TenantFeature::PURCHASE_ORDER);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\TextInput::make('code')
                    ->label('Goods Receipt Code')
                    ->columnSpan(2),

                Section::make(__('Receipt Information'))
                    ->columns(3)
                    ->columnSpan(2)
                    ->schema([
                        Forms\Components\Select::make('received_by')
                            ->relationship('receivedBy', 'name')
                            ->label('Received By'),

                        Forms\Components\DatePicker::make('date')
                            ->label('Received Date'),

                        Forms\Components\Textarea::make('notes')
                            ->label('Notes'),

                        Forms\Components\FileUpload::make('attachment')
                            ->label('Delivery Note Attachment')
                            // ->disk('public')
                            ->directory('purchases/goods-receipts')
                            ->openable()
                            ->downloadable()
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpan(3),
                    ]),

                Section::make(__('Items'))
                    ->columnSpanFull()
                    ->description(__('Received product items.'))
                    ->schema([

                        Forms\Components\Repeater::make('items')
                            ->label('Products')
                            ->relationship('items')
                            ->reorderableWithDragAndDrop(false)
                            ->schema([

                                Forms\Components\TextInput::make('product_name')
                                    ->label('Product')
                                    ->formatStateUsing(fn ($record) => $record->purchaseOrderItem?->product?->name
                                    ),

                                Forms\Components\TextInput::make('variant_name')
                                    ->label('Variant')
                                    ->formatStateUsing(fn ($record) => $record->purchaseOrderItem?->productVariant?->name
                                        ?? $record->purchaseOrderItem?->productVariant?->sku
                                    ),
                                Forms\Components\TextInput::make('qty_received')
                                    ->label('Received Quantity')
                                    ->numeric(),

                                Forms\Components\Textarea::make('serials_display')
                                    ->label(__('Serial Numbers'))
                                    ->rows(3)
                                    ->formatStateUsing(fn ($record): string => $record?->serials?->pluck('serial_number')->implode("\n") ?: '-'),
                            ])

                            ->table([
                                TableColumn::make(__('Product')),
                                TableColumn::make(__('Variant')),
                                TableColumn::make(__('Received Quantity'))
                                    ->width('150px'),
                                TableColumn::make(__('Serial Numbers')),
                            ])
                            ->required(),
                    ]),

            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('code')
            ->columns([
                TextColumn::make('code')
                    ->label('Code')
                    ->searchable(),
                TextColumn::make('receivedBy.name')
                    ->label('Received By'),
                TextColumn::make('created_at')
                    ->label('Created at')
                    ->date(),
                TextColumn::make('updated_at')
                    ->label('Updated at')
                    ->date(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'confirmed', 'posted' => 'success',
                        'canceled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => __('Draft'),
                        'confirmed' => __('Confirmed'),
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
            // ->headerActions([
            //     CreateAction::make(),
            //     AssociateAction::make(),
            // ])
            ->recordActions([
                // EditAction::make(),
                ViewAction::make(),
                // DissociateAction::make(),
                // DeleteAction::make(),
            ]);
        // ->toolbarActions([
        //     BulkActionGroup::make([
        //         DissociateBulkAction::make(),
        //         DeleteBulkAction::make(),
        //     ]),
        // ])
    }
}
