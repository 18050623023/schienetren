<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\CmsPortfolios\Pages;

use App\Filament\Tenant\Resources\CmsPortfolios\CmsPortfolioResource;
use App\Models\Tenant\Cms\CmsCategory;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class ListCmsPortfolios extends ListRecords
{
    protected static string $resource = CmsPortfolioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manageCategories')
                ->label(__('Manage Categories'))
                ->icon(Heroicon::OutlinedTag)
                ->color('gray')
                ->modalHeading(__('Manage Portfolio Categories'))
                ->modalDescription(__('Organize categories exclusive to Portfolio items (e.g. Web, Mobile, Desktop, Design). Deleting a category keeps its portfolio items as Uncategorized.'))
                ->modalWidth('2xl')
                ->visible(fn (): bool => CmsPortfolioResource::canCreate())
                ->fillForm(fn (): array => [
                    'categories' => CmsCategory::query()
                        ->forPortfolio()
                        ->ordered()
                        ->get()
                        ->map(fn (CmsCategory $category): array => [
                            'id' => $category->id,
                            'name' => $category->name,
                            'slug' => $category->slug,
                            'is_active' => $category->is_active,
                        ])
                        ->all(),
                ])
                ->schema([
                    Repeater::make('categories')
                        ->hiddenLabel()
                        ->reorderable()
                        ->reorderableWithButtons()
                        ->collapsible()
                        ->defaultItems(0)
                        ->addActionLabel(__('Add Portfolio Category'))
                        ->itemLabel(fn (array $state): ?string => filled($state['name'] ?? null) ? (string) $state['name'] : null)
                        ->schema([
                            Hidden::make('id'),
                            Grid::make(12)
                                ->schema([
                                    TextInput::make('name')
                                        ->label('Category Name')
                                        ->placeholder(__('e.g. Web, Mobile, Desktop, Design'))
                                        ->required()
                                        ->maxLength(120)
                                        ->columnSpan(['default' => 12, 'sm' => 6]),

                                    TextInput::make('slug')
                                        ->label('Slug')
                                        ->placeholder(__('Auto'))
                                        ->maxLength(140)
                                        ->columnSpan(['default' => 8, 'sm' => 4]),

                                    Toggle::make('is_active')
                                        ->label('Active')
                                        ->default(true)
                                        ->inline(false)
                                        ->columnSpan(['default' => 4, 'sm' => 2]),
                                ]),
                        ]),
                ])
                ->action(function (array $data): void {
                    abort_unless(CmsPortfolioResource::canCreate(), 403);

                    static::syncPortfolioCategories((array) ($data['categories'] ?? []));

                    Notification::make()
                        ->title(__('Portfolio categories saved successfully'))
                        ->success()
                        ->send();
                }),

            CreateAction::make(),
        ];
    }

    /**
     * Sinkronkan daftar kategori khusus `type = 'portfolio'` dari modal Repeater
     * tanpa pernah menyentuh kategori bertipe lain (seperti `post`).
     *
     * @param  array<int|string, array<string, mixed>>  $items
     */
    public static function syncPortfolioCategories(array $items): void
    {
        DB::transaction(function () use ($items): void {
            $normalizedItems = array_values($items);
            $incomingIds = collect($normalizedItems)
                ->pluck('id')
                ->filter(fn (mixed $id): bool => is_numeric($id))
                ->map(fn (mixed $id): int => (int) $id)
                ->values()
                ->all();

            // Hapus kategori portfolio yang dibuang dari daftar terlebih dahulu agar slug-nya bebas dipakai ulang
            CmsCategory::query()
                ->forPortfolio()
                ->when($incomingIds !== [], fn ($q) => $q->whereNotIn('id', $incomingIds))
                ->delete();

            foreach ($normalizedItems as $index => $row) {
                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $id = isset($row['id']) && is_numeric($row['id']) ? (int) $row['id'] : null;
                $existing = $id !== null
                    ? CmsCategory::query()->forPortfolio()->find($id)
                    : null;

                $rawSlug = trim((string) ($row['slug'] ?? ''));
                $slugSource = $rawSlug !== '' ? $rawSlug : $name;
                $uniqueSlug = CmsCategory::generateUniqueSlug(
                    $slugSource,
                    CmsCategory::TYPE_PORTFOLIO,
                    $existing?->id
                );

                $payload = [
                    'type' => CmsCategory::TYPE_PORTFOLIO,
                    'name' => $name,
                    'slug' => $uniqueSlug,
                    'sort_order' => $index + 1,
                    'is_active' => (bool) ($row['is_active'] ?? true),
                ];

                if ($existing !== null) {
                    $existing->update($payload);
                } else {
                    CmsCategory::create($payload);
                }
            }
        });
    }
}
