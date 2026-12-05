<?php

namespace App\Filament\Tenant\Resources\Permissions\Tables;

use App\Services\PermissionService;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PermissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Permission')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('module_label')
                    ->label('Module')
                    ->badge()
                    ->getStateUsing(function ($record): string {
                        $service = app(PermissionService::class);
                        $slug = $service->extractSlugFromPermissionName((string) $record->name);

                        return $service->getModuleLabelForPermissionSlug($slug);
                    }),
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

                        return $query->where(function (Builder $q) use ($slugs): void {
                            foreach ($slugs as $slug) {
                                $q->orWhere('name', 'like', "%:{$slug}")
                                    ->orWhere('name', $slug);
                            }
                        });
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
