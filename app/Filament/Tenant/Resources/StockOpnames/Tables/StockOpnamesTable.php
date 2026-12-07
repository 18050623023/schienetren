<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Tables;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Actions\ActionStatus;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Support\ModalDescriptions;
use App\Filament\Tenant\Resources\StockOpnames\StockOpnameResource;
use App\Models\Tenant\Branch;
use App\Models\Tenant\StockOpname;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockOpnamesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            // Klik baris langsung membuka halaman kerja yang relevan (Audit untuk in_progress, Review untuk draft/posted/canceled).
            ->recordUrl(function (StockOpname $record): ?string {
                if (
                    $record->type === 'regular'
                    && $record->status === 'in_progress'
                    && tenant()?->hasFeatureCode(TenantFeature::STOCK_OPNAME)
                ) {
                    return StockOpnameResource::getUrl('audit');
                }

                if ($record->type === 'regular' && ! tenant()?->hasFeatureCode(TenantFeature::STOCK_OPNAME)) {
                    return null;
                }

                return StockOpnameResource::canView($record)
                    ? StockOpnameResource::getUrl('view', ['record' => $record])
                    : null;
            })
            ->columns([
                Tables\Columns\TextColumn::make('reference')
                    ->label(__('Reference'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('branch.name')
                    ->label(__('Branch'))
                    ->searchable(),

                Tables\Columns\TextColumn::make('date')
                    ->label(__('Date'))
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('items_count')
                    ->label(__('Items'))
                    ->counts('items'),

                // status
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'posted' => 'success',
                        'in_progress' => 'warning',
                        'draft' => 'info',
                        'canceled' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('createdBy.name')
                    ->label(__('Created By'))
                    ->searchable(),

                Tables\Columns\TextColumn::make('postedBy.name')
                    ->label(__('Posted By'))
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('cenceledBy.name')
                    ->label(__('Canceled By'))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\Filter::make('branch')
                    ->label('Branch')
                    ->visible(fn () => blank(session('current_branch_id')))
                    ->form([
                        Select::make('branch_id')
                            ->label('Branch')
                            ->options(fn () => Branch::pluck('name', 'id')->toArray()),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['branch_id'] ?? null,
                        fn (Builder $q, $branchId) => $q->where('branch_id', $branchId)
                    )),
            ])
            ->recordActions([
                // Aksi utama langsung terlihat di baris tabel tanpa harus membuka menu titik tiga.
                Action::make('continue_counting')
                    ->label(__('Continue Counting'))
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->visible(fn (StockOpname $record): bool => $record->type === 'regular'
                        && $record->status === 'in_progress'
                        && (bool) tenant()?->hasFeatureCode(TenantFeature::STOCK_OPNAME)
                    )
                    ->url(fn (): string => StockOpnameResource::getUrl('audit')),

                Action::make('review_and_post')
                    ->label(__('Review & Post'))
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color('success')
                    ->visible(function (StockOpname $record): bool {
                        if ($record->type === 'regular' && ! tenant()?->hasFeatureCode(TenantFeature::STOCK_OPNAME)) {
                            return false;
                        }

                        return $record->status === 'draft' && StockOpnameResource::canView($record);
                    })
                    ->url(fn (StockOpname $record): string => StockOpnameResource::getUrl('view', ['record' => $record])),

                Action::make('view_detail')
                    ->label(__('View'))
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->visible(function (StockOpname $record): bool {
                        if ($record->type === 'regular' && ! tenant()?->hasFeatureCode(TenantFeature::STOCK_OPNAME)) {
                            return false;
                        }

                        return in_array($record->status, ['posted', 'canceled'], true)
                            && StockOpnameResource::canView($record);
                    })
                    ->url(fn (StockOpname $record): string => StockOpnameResource::getUrl('view', ['record' => $record])),

                // Menu sekunder (Cancel) ditaruh di titik tiga agar baris tabel tetap rapi.
                ActionGroup::make([
                    Action::make('cancel')
                        ->icon('heroicon-s-x-mark')
                        ->label(__('Cancel'))
                        ->color('danger')
                        ->visible(function (StockOpname $record) {
                            if ($record->type === 'regular' && ! tenant()?->hasFeatureCode(TenantFeature::STOCK_OPNAME)) {
                                return false;
                            }

                            return in_array($record->status, ['draft', 'in_progress'], true);
                        })
                        ->requiresConfirmation()
                        ->modalHeading(fn (StockOpname $record) => $record->type === 'initial'
                            ? __('Cancel Initial Stock Draft?')
                            : __('Cancel Stock Audit?')
                        )
                        ->modalDescription(fn (StockOpname $record) => $record->type === 'initial'
                            ? ModalDescriptions::initialStockCancel()
                            : ModalDescriptions::stockAuditCancel()
                        )
                        ->action(fn (StockOpname $record) => $record->type === 'initial'
                            ? ActionStatus::initialStockCancel($record)
                            : ActionStatus::stockAuditCancel($record)
                        ),
                ]),
            ])
            ->toolbarActions([]);
    }
}
