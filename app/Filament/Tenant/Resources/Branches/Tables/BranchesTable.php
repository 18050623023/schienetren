<?php

namespace App\Filament\Tenant\Resources\Branches\Tables;

use App\Models\Tenant\Branch;
use EduardoRibeiroDev\FilamentLeaflet\Layers\Marker;
use EduardoRibeiroDev\FilamentLeaflet\Tables\MapColumn;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class BranchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable(),
                TextColumn::make('code')
                    ->label('Branch Code')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Phone')
                    ->searchable(),
                TextColumn::make('address')
                    ->label('Address')
                    ->searchable(),

                MapColumn::make('location')
                    ->label('Location')
                    ->height(100)
                    ->zoom(14)
                    ->state(function ($record) {
                        // Kembalikan array kosong (bukan null) agar Object.values() di filament-leaflet tidak melempar TypeError
                        if ($record->latitude === null || $record->longitude === null) {
                            return [];
                        }

                        return [
                            'lat' => $record->latitude,
                            'lng' => $record->longitude,
                        ];
                    })
                    ->pickMarker(fn (Marker $marker) => $marker->black())
                    ->static(),    // Disable interactions in table preview

                ToggleColumn::make('is_active')
                    ->label('Active')
                    ->updateStateUsing(function ($record, $state) {
                        if ($state) {
                            $check = Branch::checkActiveLimit($record);

                            if (! $check->passed) {
                                Notification::make()
                                    ->danger()
                                    ->title($check->message)
                                    ->send();

                                return ['error' => $check->message];
                            }
                        }

                        $record->is_active = $state;
                        $record->save();

                        return $state;
                    }),
                TextColumn::make('created_at')
                    ->label('Created at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Updated at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

            ])
            ->filters([
                TrashedFilter::make(),
                //
            ])
            ->recordActions([
                RestoreAction::make(),
                ForceDeleteAction::make(),
                EditAction::make(),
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
