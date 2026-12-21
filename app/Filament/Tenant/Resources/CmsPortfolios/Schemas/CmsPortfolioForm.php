<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\CmsPortfolios\Schemas;

use App\Models\Tenant\Cms\CmsCategory;
use App\Models\Tenant\Cms\CmsPortfolio;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

/**
 * Skema form pembuatan & pengeditan Portfolio CMS tenant, dengan pemilihan kategori
 * yang dikunci khusus `type = 'portfolio'` agar tidak bercampur dengan Produk maupun Post.
 */
class CmsPortfolioForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'lg' => 3])
                    ->columnSpanFull()
                    ->schema([
                        Group::make()
                            ->columnSpan(['default' => 1, 'lg' => 2])
                            ->schema([
                                Section::make(__('Portfolio Content'))
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('title')
                                            ->label('Portfolio Title')
                                            ->placeholder(__('e.g. Integrated POS & Service Center ERP'))
                                            ->required()
                                            ->maxLength(200)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (?string $state, Set $set, Get $get, ?CmsPortfolio $record): void {
                                                if ($record === null && blank($get('slug')) && filled($state)) {
                                                    $set('slug', Str::slug($state));
                                                }
                                            }),

                                        TextInput::make('slug')
                                            ->label('URL Slug')
                                            ->placeholder('integrated-pos-service-center-erp')
                                            ->required()
                                            ->maxLength(220)
                                            ->unique('cms_portfolios', 'slug', ignoreRecord: true)
                                            ->helperText(__('Used for public URL: /portfolio/{slug}')),

                                        Textarea::make('summary')
                                            ->label('Short Summary')
                                            ->placeholder(__('Brief 1–2 sentence overview displayed on portfolio cards and SEO meta description.'))
                                            ->rows(2)
                                            ->maxLength(400)
                                            ->columnSpanFull(),

                                        RichEditor::make('content')
                                            ->label('Description / Case Study')
                                            ->required()
                                            ->disableToolbarButtons(['attachFiles'])
                                            ->columnSpanFull(),
                                    ]),

                                Section::make(__('Additional Photo Gallery'))
                                    ->description(__('Optional — upload and reorder supporting screenshots or before/after work photos.'))
                                    ->collapsible()
                                    ->schema([
                                        FileUpload::make('gallery')
                                            ->label('Gallery Photos')
                                            ->hiddenLabel()
                                            ->multiple()
                                            ->reorderable()
                                            ->appendFiles()
                                            ->image()
                                            ->disk('public')
                                            ->directory('cms/portfolios/gallery')
                                            ->visibility('public')
                                            ->acceptedFileTypes(['image/webp', 'image/png', 'image/jpeg'])
                                            ->maxSize(3072)
                                            ->maxFiles(10)
                                            ->panelLayout('grid')
                                            ->nullable(),
                                    ]),
                            ]),

                        Group::make()
                            ->columnSpan(['default' => 1, 'lg' => 1])
                            ->schema([
                                Section::make(__('Publishing & Thumbnail'))
                                    ->schema([
                                        FileUpload::make('thumbnail')
                                            ->label('Cover Thumbnail')
                                            ->required()
                                            ->image()
                                            ->disk('public')
                                            ->directory('cms/portfolios/thumbnails')
                                            ->visibility('public')
                                            ->acceptedFileTypes(['image/webp', 'image/png', 'image/jpeg'])
                                            ->maxSize(3072)
                                            ->imagePreviewHeight('160')
                                            ->helperText(__('WebP, PNG, or JPG (recommended 16:10 or 16:9, max 3 MB).')),

                                        Select::make('cms_category_id')
                                            ->label('Portfolio Category')
                                            ->placeholder(__('Select category'))
                                            ->searchable()
                                            ->preload()
                                            ->nullable()
                                            ->relationship(
                                                name: 'category',
                                                titleAttribute: 'name',
                                                modifyQueryUsing: fn (Builder $query): Builder => $query->forPortfolio()->ordered(),
                                            )
                                            ->createOptionModalHeading(__('Create Portfolio Category'))
                                            ->createOptionForm(static::categoryModalSchema())
                                            ->createOptionUsing(function (array $data): int {
                                                $data['type'] = CmsCategory::TYPE_PORTFOLIO;

                                                return CmsCategory::create($data)->getKey();
                                            })
                                            ->editOptionModalHeading(__('Edit Portfolio Category'))
                                            ->editOptionForm(static::categoryModalSchema()),

                                        Select::make('status')
                                            ->label('Status')
                                            ->options(fn (): array => CmsPortfolio::statusOptions())
                                            ->default(CmsPortfolio::STATUS_DRAFT)
                                            ->required()
                                            ->native(false),

                                        DateTimePicker::make('published_at')
                                            ->label('Publish Date')
                                            ->seconds(false)
                                            ->helperText(__('Auto-filled when published if left blank.')),

                                        TextInput::make('sort_order')
                                            ->label('Display Order')
                                            ->numeric()
                                            ->minValue(0)
                                            ->default(0)
                                            ->helperText(__('Lower numbers appear earlier.')),

                                        Toggle::make('is_featured')
                                            ->label('Featured on Landing Page')
                                            ->helperText(__('Prioritize this work in the homepage portfolio showcase.'))
                                            ->default(false),
                                    ]),

                                Section::make(__('Project Metadata (Optional)'))
                                    ->collapsible()
                                    ->schema([
                                        TextInput::make('client_name')
                                            ->label('Client / Device')
                                            ->placeholder(__('e.g. PT Nusantara / MacBook Pro M2'))
                                            ->maxLength(150),

                                        TextInput::make('project_url')
                                            ->label('Project / Live Demo URL')
                                            ->placeholder('https://example.com')
                                            ->url()
                                            ->rules(['nullable', 'regex:/^https?:\/\//i'])
                                            ->maxLength(500),

                                        TagsInput::make('tags')
                                            ->label('Labels / Tech Stack')
                                            ->placeholder(__('Type label and press Enter')),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    /**
     * Skema modal cepat tambah/edit kategori khusus `type = 'portfolio'`.
     *
     * @return array<int, \Filament\Schemas\Components\Component>
     */
    public static function categoryModalSchema(): array
    {
        return [
            TextInput::make('name')
                ->label('Category Name')
                ->placeholder(__('e.g. Web, Mobile, Desktop, Design'))
                ->required()
                ->maxLength(120),

            TextInput::make('slug')
                ->label('Slug')
                ->placeholder(__('Leave blank to generate automatically'))
                ->maxLength(140)
                ->unique(
                    table: 'cms_categories',
                    column: 'slug',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('type', CmsCategory::TYPE_PORTFOLIO),
                ),

            TextInput::make('sort_order')
                ->label('Display Order')
                ->numeric()
                ->minValue(0)
                ->default(0),

            Toggle::make('is_active')
                ->label('Active')
                ->default(true),
        ];
    }
}
