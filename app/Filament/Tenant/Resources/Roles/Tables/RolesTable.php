<?php

namespace App\Filament\Tenant\Resources\Roles\Tables;

use App\Services\PermissionService;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('deleted_at')
                    ->label('Deleted at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('name')
                    ->label('Role Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('module_scope')
                    ->label('Module Scope')
                    ->badge()
                    ->separator(',')
                    ->getStateUsing(function ($record): array {
                        return app(PermissionService::class)->getModuleLabelsForPermissions(
                            $record->permissions->pluck('name')
                        );
                    })
                    ->placeholder(__('No permissions assigned')),
                TextColumn::make('guard_name')
                    ->label('Guard Name')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
                SelectFilter::make('module_group')
                    ->label('Module Category')
                    ->options(fn (): array => app(PermissionService::class)->getActiveModuleGroupOptionsForTenant())
                    ->query(function (Builder $query, array $data): Builder {
                        $groupKey = $data['value'] ?? null;
                        if (! $groupKey) {
                            return $query;
                        }

                        $slugs = app(PermissionService::class)->getActiveSlugsInModuleGroup($groupKey);
                        if (empty($slugs)) {
                            return $query->whereRaw('1 = 0');
                        }

                        return $query->whereHas('permissions', function (Builder $permQuery) use ($slugs): void {
                            $permQuery->where(function (Builder $nested) use ($slugs): void {
                                foreach ($slugs as $slug) {
                                    $nested->orWhere('name', 'like', "%:{$slug}");
                                }
                            });
                        });
                    }),
                TrashedFilter::make(),
            ])
            ->recordActions([
                RestoreAction::make(),
                ForceDeleteAction::make(),
                EditAction::make(),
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
