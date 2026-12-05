<?php

namespace App\Filament\Tenant\Resources\DeviceTypes\RelationManagers;

use App\Models\Tenant\ChecklistTemplate;
use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ChecklistsRelationManager extends RelationManager
{
    protected static string $relationship = 'checklists';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Checklists');
    }

    protected static function getModelLabel(): ?string
    {
        return __('Checklist');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Name')
                    ->required()
                    ->maxLength(255)
                    ->live()
                    ->unique(
                        ignoreRecord: true,
                    )
                    ->afterStateUpdated(function ($state, $set) {
                        $exists = ChecklistTemplate::where('name', $state)->exists();

                        if ($exists) {
                            Notification::make()
                                ->title(__('Name is already in use'))
                                ->danger()
                                ->send();

                            // Kosongkan field
                            $set('name', '');
                        }
                    }),
                Textarea::make('description')
                    ->label('Description'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable(),
                TextColumn::make('description')
                    ->label('Description'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
            ])
            ->recordActions([
                EditAction::make(),
                DissociateAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DissociateBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
                CreateAction::make(),
                AssociateAction::make(),
            ]);
    }
}
