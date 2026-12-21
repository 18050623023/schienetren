<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\CmsPortfolios\Tables;

use App\Models\Tenant\Cms\CmsCategory;
use App\Models\Tenant\Cms\CmsPortfolio;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;

class CmsPortfoliosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('Thumbnail')
                    ->disk('public')
                    ->imageHeight(48)
                    ->imageWidth(72)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover']),

                TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->description(fn (CmsPortfolio $record): ?string => $record->client_name),

                TextColumn::make('category.name')
                    ->label('Category')
                    ->badge()
                    ->color('primary')
                    ->placeholder(__('Uncategorized'))
                    ->sortable(),

                TextColumn::make('tags')
                    ->label('Labels / Tech Stack')
                    ->badge()
                    ->color('gray')
                    ->limitList(3)
                    ->toggleable(),

                ToggleColumn::make('is_featured')
                    ->label('Featured'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        CmsPortfolio::STATUS_PUBLISHED => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => CmsPortfolio::statusOptions()[$state] ?? $state)
                    ->sortable(),

                TextColumn::make('published_at')
                    ->label('Published At')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('cms_category_id')
                    ->label('Category')
                    ->relationship(
                        name: 'category',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->where('type', CmsCategory::TYPE_PORTFOLIO)->ordered(),
                    )
                    ->preload(),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options(fn (): array => CmsPortfolio::statusOptions()),

                TernaryFilter::make('is_featured')
                    ->label('Featured'),
            ])
            ->recordActions([
                Action::make('viewPublic')
                    ->label(__('View on Website'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (CmsPortfolio $record): string => url('/portfolio/'.$record->slug), shouldOpenInNewTab: true)
                    ->visible(fn (CmsPortfolio $record): bool => $record->isPublished() && Route::has('tenant.portfolio.show')),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
