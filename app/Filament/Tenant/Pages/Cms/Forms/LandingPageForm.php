<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Pages\Cms\Forms;

use App\Services\Cms\LandingSettingsService;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Skema form pengaturan konten & aset visual Landing Page publik tenant pada modul CMS.
 */
class LandingPageForm
{
    /**
     * @return array<int, Component>
     */
    public static function components(): array
    {
        return [
            Section::make(__('Visual Assets'))
                ->description(__('Upload transparent WebP/PNG logo assets for dark & light themes. Primary brand name, WhatsApp number, operating hours, and branch locations are reused from General Settings & Branches.'))
                ->columns(2)
                ->schema([
                    FileUpload::make('logo_dark')
                        ->label(__('Logo (Dark Mode / Dark Hero & Footer)'))
                        ->image()
                        ->disk('public')
                        ->directory('images/landing')
                        ->visibility('public')
                        ->acceptedFileTypes(['image/webp', 'image/png'])
                        ->maxSize(1024)
                        ->imagePreviewHeight('72')
                        ->helperText(__('WebP or PNG transparent (recommended height 80–120px, max 1 MB). Falls back to default Brand Logo if empty.'))
                        ->nullable(),

                    FileUpload::make('logo_light')
                        ->label(__('Logo (Light Mode Navbar)'))
                        ->image()
                        ->disk('public')
                        ->directory('images/landing')
                        ->visibility('public')
                        ->acceptedFileTypes(['image/webp', 'image/png'])
                        ->maxSize(1024)
                        ->imagePreviewHeight('72')
                        ->helperText(__('WebP or PNG transparent (recommended height 80–120px, max 1 MB). Falls back to Dark Logo / Brand Logo if empty.'))
                        ->nullable(),
                ]),

            Section::make(__('Hero, Badges & Marquee'))
                ->columns(2)
                ->collapsible()
                ->schema([
                    TextInput::make('hero_eyebrow')
                        ->label(__('Hero Eyebrow Badge'))
                        ->placeholder('Surabaya • Cek & Konsultasi GRATIS')
                        ->maxLength(120)
                        ->columnSpanFull(),

                    TextInput::make('hero_headline')
                        ->label(__('Hero Headline (Main Line)'))
                        ->placeholder('Solusi Cepat')
                        ->maxLength(120),

                    TextInput::make('hero_headline_accent')
                        ->label(__('Hero Headline (Accent Line)'))
                        ->placeholder('Masalah Laptop & PC')
                        ->maxLength(120),

                    Textarea::make('hero_subheadline')
                        ->label(__('Hero Subheadline'))
                        ->rows(2)
                        ->maxLength(300)
                        ->columnSpanFull(),

                    TextInput::make('hero_cta_label')
                        ->label(__('Primary CTA Button Label'))
                        ->placeholder('Konsultasi GRATIS')
                        ->maxLength(60),

                    TextInput::make('hero_badge_primary')
                        ->label(__('Floating Hero Badge 1'))
                        ->placeholder('Pengerjaan 2 Jam')
                        ->maxLength(60),

                    TextInput::make('hero_badge_secondary')
                        ->label(__('Floating Hero Badge 2'))
                        ->placeholder('Garansi 5 Tahun')
                        ->maxLength(60),

                    TagsInput::make('marquee_items')
                        ->label(__('Issue Marquee Ticker Items'))
                        ->placeholder(__('Add issue keyword and press Enter'))
                        ->helperText(__('Displayed on the moving ticker below the Hero section (e.g. LCD PECAH, MATI TOTAL, OVERHEAT).'))
                        ->columnSpanFull(),

                    Repeater::make('stats')
                        ->label(__('Trust Statistics'))
                        ->helperText(__('Leave empty to hide the statistics row in the Hero section.'))
                        ->maxItems(4)
                        ->columns(3)
                        ->defaultItems(0)
                        ->collapsible()
                        ->columnSpanFull()
                        ->schema([
                            TextInput::make('value')
                                ->label(__('Value'))
                                ->placeholder('5.200+')
                                ->required()
                                ->maxLength(30),
                            TextInput::make('label')
                                ->label(__('Label'))
                                ->placeholder('Pelanggan')
                                ->required()
                                ->maxLength(40),
                            Toggle::make('has_star')
                                ->label(__('Show Star Icon'))
                                ->default(false),
                        ]),
                ]),

            Section::make(__('Services & Advantages'))
                ->collapsible()
                ->schema([
                    Repeater::make('services')
                        ->label(__('Featured Service Cards'))
                        ->maxItems(8)
                        ->columns(3)
                        ->defaultItems(0)
                        ->collapsible()
                        ->schema([
                            Select::make('icon')
                                ->label(__('Preset Icon'))
                                ->options(fn (): array => LandingSettingsService::presetIconOptions())
                                ->default('wrench')
                                ->required()
                                ->native(false),
                            TextInput::make('title')
                                ->label(__('Service Title'))
                                ->required()
                                ->maxLength(80),
                            Textarea::make('description')
                                ->label(__('Short Description'))
                                ->rows(2)
                                ->required()
                                ->maxLength(200),
                        ]),

                    Repeater::make('advantages')
                        ->label(__('Why Choose Us Cards'))
                        ->maxItems(6)
                        ->columns(3)
                        ->defaultItems(0)
                        ->collapsible()
                        ->schema([
                            Select::make('icon')
                                ->label(__('Preset Icon'))
                                ->options(fn (): array => LandingSettingsService::presetIconOptions())
                                ->default('shield')
                                ->required()
                                ->native(false),
                            TextInput::make('title')
                                ->label(__('Advantage Title'))
                                ->required()
                                ->maxLength(80),
                            Textarea::make('description')
                                ->label(__('Short Description'))
                                ->rows(2)
                                ->required()
                                ->maxLength(200),
                        ]),
                ]),

            Section::make(__('Official Channels (Lanyard Cards)'))
                ->description(__('WhatsApp card & QR SVG are fixed automatically as the 1st card from the Primary WhatsApp Number in the General tab (or the first active branch). Add up to 3 additional channels below (max 4 cards total).'))
                ->columns(2)
                ->collapsible()
                ->schema([
                    Repeater::make('channels.items')
                        ->label(__('Additional Official Channels'))
                        ->helperText(__('WhatsApp is fixed as the 1st card automatically. Add up to 3 custom channels (total max 4 cards).'))
                        ->maxItems(LandingSettingsService::MAX_CUSTOM_CHANNELS)
                        ->columns(2)
                        ->defaultItems(0)
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => filled($state['platform'] ?? null) ? (string) $state['platform'] : null)
                        ->columnSpanFull()
                        ->schema([
                            TextInput::make('platform')
                                ->label(__('Platform Name'))
                                ->placeholder('Instagram / Tokopedia / Shopee')
                                ->required()
                                ->maxLength(60),

                            Select::make('icon')
                                ->label(__('Platform Icon'))
                                ->options(fn (): array => LandingSettingsService::channelIconOptions())
                                ->default('instagram')
                                ->required()
                                ->native(false)
                                ->live(),

                            FileUpload::make('custom_icon')
                                ->label(__('Custom Icon'))
                                ->image()
                                ->disk('public')
                                ->directory('images/landing/channels')
                                ->visibility('public')
                                ->acceptedFileTypes(['image/webp', 'image/png', 'image/jpeg'])
                                ->maxSize(512)
                                ->imagePreviewHeight('48')
                                ->helperText(__('Transparent PNG/WebP recommended (square, e.g. 64×64px, max 512 KB).'))
                                ->visible(fn (Get $get): bool => $get('icon') === LandingSettingsService::CHANNEL_ICON_OTHER)
                                ->required(fn (Get $get): bool => $get('icon') === LandingSettingsService::CHANNEL_ICON_OTHER)
                                ->columnSpanFull(),

                            TextInput::make('value')
                                ->label(__('Label / Username'))
                                ->placeholder('@schienetren.dev')
                                ->required()
                                ->maxLength(80),

                            TextInput::make('caption')
                                ->label(__('Subtitle (Optional)'))
                                ->placeholder('Update & Portfolio')
                                ->maxLength(80),

                            TextInput::make('url')
                                ->label(__('Channel URL'))
                                ->url()
                                ->required()
                                ->placeholder('https://instagram.com/schienetren.dev')
                                ->columnSpanFull(),
                        ]),
                ]),

            Section::make(__('Testimonials, FAQ & Closing CTA'))
                ->collapsible()
                ->schema([
                    Repeater::make('testimonials')
                        ->label(__('Customer Testimonials'))
                        ->helperText(__('Leave empty to hide the testimonials column.'))
                        ->maxItems(12)
                        ->columns(3)
                        ->defaultItems(0)
                        ->collapsible()
                        ->schema([
                            TextInput::make('name')
                                ->label(__('Customer Name'))
                                ->required()
                                ->maxLength(80),
                            TextInput::make('role')
                                ->label(__('Role / Location'))
                                ->placeholder('Surabaya')
                                ->maxLength(80),
                            Select::make('rating')
                                ->label(__('Rating'))
                                ->options([
                                    5 => '5 / 5',
                                    4 => '4 / 5',
                                    3 => '3 / 5',
                                ])
                                ->default(5)
                                ->required()
                                ->native(false),
                            Textarea::make('quote')
                                ->label(__('Review Text'))
                                ->rows(2)
                                ->required()
                                ->maxLength(300)
                                ->columnSpanFull(),
                        ]),

                    Repeater::make('faqs')
                        ->label(__('Frequently Asked Questions (FAQ)'))
                        ->helperText(__('Leave empty to hide the FAQ accordion.'))
                        ->maxItems(12)
                        ->defaultItems(0)
                        ->collapsible()
                        ->schema([
                            TextInput::make('question')
                                ->label(__('Question'))
                                ->required()
                                ->maxLength(160),
                            Textarea::make('answer')
                                ->label(__('Answer'))
                                ->rows(3)
                                ->required()
                                ->maxLength(600),
                        ]),

                    TextInput::make('closing_cta.title')
                        ->label(__('Closing Banner Title'))
                        ->placeholder('Kunjungi Cabang Kami')
                        ->maxLength(100),

                    Textarea::make('closing_cta.subtitle')
                        ->label(__('Closing Banner Subtitle'))
                        ->rows(2)
                        ->maxLength(240),
                ]),
        ];
    }
}
