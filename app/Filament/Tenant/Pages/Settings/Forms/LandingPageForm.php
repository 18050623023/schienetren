<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Pages\Settings\Forms;

use App\Services\TenantLandingPageService;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;

class LandingPageForm
{
    /**
     * Tab pengaturan konten & aset visual Landing Page khusus.
     * Hanya ditampilkan jika tenant memiliki fitur TenantFeature::CUSTOM_LANDING_PAGE.
     */
    public static function make(): ?Tab
    {
        if (! TenantLandingPageService::canCustomizeLandingPage()) {
            return null;
        }

        return Tab::make(__('Landing Page'))
            ->icon(Heroicon::OutlinedGlobeAlt)
            ->schema([
                Section::make(__('Visual Assets'))
                    ->description(__('Upload transparent WebP/PNG assets for dark & light themes and the hero visual. Primary brand name, WhatsApp number, operating hours, and branch locations are reused from General Settings & Branches.'))
                    ->columns(2)
                    ->schema([
                        FileUpload::make('landing_settings.logo_dark')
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

                        FileUpload::make('landing_settings.logo_light')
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

                        FileUpload::make('landing_settings.hero_image')
                            ->label(__('Hero Laptop / Showcase Image'))
                            ->image()
                            ->disk('public')
                            ->directory('images/landing')
                            ->visibility('public')
                            ->acceptedFileTypes(['image/webp', 'image/png'])
                            ->maxSize(2048)
                            ->imagePreviewHeight('140')
                            ->helperText(__('Transparent WebP recommended (±900×700px, max 2 MB) for fast LCP performance.'))
                            ->columnSpanFull()
                            ->nullable(),
                    ]),

                Section::make(__('Hero, Badges & Marquee'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('landing_settings.hero_eyebrow')
                            ->label(__('Hero Eyebrow Badge'))
                            ->placeholder('Surabaya • Cek & Konsultasi GRATIS')
                            ->maxLength(120)
                            ->columnSpanFull(),

                        TextInput::make('landing_settings.hero_headline')
                            ->label(__('Hero Headline (Main Line)'))
                            ->placeholder('Solusi Cepat')
                            ->maxLength(120),

                        TextInput::make('landing_settings.hero_headline_accent')
                            ->label(__('Hero Headline (Accent Line)'))
                            ->placeholder('Masalah Laptop & PC')
                            ->maxLength(120),

                        Textarea::make('landing_settings.hero_subheadline')
                            ->label(__('Hero Subheadline'))
                            ->rows(2)
                            ->maxLength(300)
                            ->columnSpanFull(),

                        TextInput::make('landing_settings.hero_cta_label')
                            ->label(__('Primary CTA Button Label'))
                            ->placeholder('Konsultasi GRATIS')
                            ->maxLength(60),

                        TextInput::make('landing_settings.hero_badge_primary')
                            ->label(__('Floating Hero Badge 1'))
                            ->placeholder('Pengerjaan 2 Jam')
                            ->maxLength(60),

                        TextInput::make('landing_settings.hero_badge_secondary')
                            ->label(__('Floating Hero Badge 2'))
                            ->placeholder('Garansi 5 Tahun')
                            ->maxLength(60),

                        TagsInput::make('landing_settings.marquee_items')
                            ->label(__('Issue Marquee Ticker Items'))
                            ->placeholder(__('Add issue keyword and press Enter'))
                            ->helperText(__('Displayed on the moving ticker below the Hero section (e.g. LCD PECAH, MATI TOTAL, OVERHEAT).'))
                            ->columnSpanFull(),

                        Repeater::make('landing_settings.stats')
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
                        Repeater::make('landing_settings.services')
                            ->label(__('Featured Service Cards'))
                            ->maxItems(8)
                            ->columns(3)
                            ->defaultItems(0)
                            ->collapsible()
                            ->schema([
                                Select::make('icon')
                                    ->label(__('Preset Icon'))
                                    ->options(fn (): array => TenantLandingPageService::presetIconOptions())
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

                        Repeater::make('landing_settings.advantages')
                            ->label(__('Why Choose Us Cards'))
                            ->maxItems(6)
                            ->columns(3)
                            ->defaultItems(0)
                            ->collapsible()
                            ->schema([
                                Select::make('icon')
                                    ->label(__('Preset Icon'))
                                    ->options(fn (): array => TenantLandingPageService::presetIconOptions())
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
                    ->description(__('WhatsApp number & QR SVG are generated automatically from the Primary WhatsApp Number in the General tab (or the first active branch).'))
                    ->columns(2)
                    ->collapsible()
                    ->schema([
                        TextInput::make('landing_settings.channels.whatsapp_caption')
                            ->label(__('WhatsApp Card Caption'))
                            ->placeholder('Fast Response 24/7')
                            ->maxLength(60)
                            ->columnSpanFull(),

                        TextInput::make('landing_settings.channels.instagram_handle')
                            ->label(__('Instagram Handle'))
                            ->placeholder('@schienetren.dev')
                            ->maxLength(80),

                        TextInput::make('landing_settings.channels.instagram_label')
                            ->label(__('Instagram Subtitle'))
                            ->placeholder('Update & Portfolio')
                            ->maxLength(80),

                        TextInput::make('landing_settings.channels.instagram_url')
                            ->label(__('Instagram URL'))
                            ->url()
                            ->placeholder('https://instagram.com/schienetren.dev')
                            ->columnSpanFull(),

                        TextInput::make('landing_settings.channels.tokopedia_name')
                            ->label(__('Tokopedia Store Name'))
                            ->placeholder('Schienetren Official')
                            ->maxLength(80),

                        TextInput::make('landing_settings.channels.tokopedia_label')
                            ->label(__('Tokopedia Subtitle'))
                            ->placeholder('Spareparts & Servis')
                            ->maxLength(80),

                        TextInput::make('landing_settings.channels.tokopedia_url')
                            ->label(__('Tokopedia URL'))
                            ->url()
                            ->placeholder('https://tokopedia.com/schienetren')
                            ->columnSpanFull(),

                        TextInput::make('landing_settings.channels.website_label')
                            ->label(__('Website Display Label'))
                            ->placeholder('schienetren.tech')
                            ->maxLength(80),

                        TextInput::make('landing_settings.channels.website_caption')
                            ->label(__('Website Subtitle'))
                            ->placeholder('Lacak Status Service')
                            ->maxLength(80),

                        TextInput::make('landing_settings.channels.website_url')
                            ->label(__('Website / Tracking URL (Optional)'))
                            ->url()
                            ->helperText(__('Leave blank to automatically link to this tenant\'s Repair Status Tracker page.'))
                            ->columnSpanFull(),
                    ]),

                Section::make(__('Testimonials, FAQ & Closing CTA'))
                    ->collapsible()
                    ->schema([
                        Repeater::make('landing_settings.testimonials')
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

                        Repeater::make('landing_settings.faqs')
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

                        TextInput::make('landing_settings.closing_cta.title')
                            ->label(__('Closing Banner Title'))
                            ->placeholder('Kunjungi Cabang Kami')
                            ->maxLength(100),

                        Textarea::make('landing_settings.closing_cta.subtitle')
                            ->label(__('Closing Banner Subtitle'))
                            ->rows(2)
                            ->maxLength(240),
                    ]),
            ]);
    }
}
