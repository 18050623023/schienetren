<?php

namespace App\Filament\Admin\Resources\Invoices\RelationManagers;

use Filament\Forms;
// use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $recordTitleAttribute = 'item_type';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Invoice Items');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\TextInput::make('item_type')
                    ->label('Item Type')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('item_id')
                    ->label('Item ID')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('qty')
                    ->label('Quantity')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('price')
                    ->label('Price')
                    ->required()
                    ->numeric(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('item_type')
            ->columns([
                Tables\Columns\TextColumn::make('item_type')
                    ->label('Item Type'),
                Tables\Columns\TextColumn::make('item_id')
                    ->label('Item ID'),
                Tables\Columns\TextColumn::make('qty')
                    ->label('Quantity')
                    ->numeric(),
                Tables\Columns\TextColumn::make('price')
                    ->label('Price')
                    ->money('IDR', locale: 'id', decimalPlaces: 0),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                // Admin biasanya tidak membuat item manual di sini
                // Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                // Tables\Actions\EditAction::make(),
                // Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                // Tables\Actions\BulkActionGroup::make([
                //     Tables\Actions\DeleteBulkAction::make(),
                // ]),
            ]);
    }
}
