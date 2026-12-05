<?php

namespace App\Filament\Tenant\Pages\Settings\Forms;

use App\Http\Middleware\SetLocale;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;

class GeneralSettingsForm
{
    public static function make(): Tab
    {
        return Tab::make(__('General'))
            ->icon(Heroicon::OutlinedBuildingStorefront)
            ->schema([
                Section::make(__('Brand Identity & Appearance'))
                    ->description(__('Configure your store name, brand logo, and tenant theme color.'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('brand_name')
                            ->label('Brand Name')
                            ->placeholder('Schienetren'),

                        ColorPicker::make('color_primary')
                            ->label('Tenant Primary Color')
                            ->helperText(__('Automatically applied to the admin panel primary color, storefront homepage, and status tracker page.'))
                            ->nullable(),

                        Select::make('default_locale')
                            ->label('Default Language')
                            ->options(fn (): array => SetLocale::supportedLocales())
                            ->default(config('app.locale', 'en'))
                            ->required()
                            ->in(fn (): array => array_keys(SetLocale::supportedLocales()))
                            ->helperText(fn (): string => __('Default language for this tenant. Each user can still choose their own language in Edit Profile or the user menu.')),

                        FileUpload::make('brand_logo')
                            ->label('Brand / Store Logo')
                            ->image()
                            ->disk('public')
                            ->directory('images/branding')
                            ->visibility('public')
                            ->maxSize(2048)
                            ->imagePreviewHeight('80')
                            ->helperText(__('PNG, JPG, or WebP format (max 2 MB). Applied to admin panel, favicon, storefront homepage, status tracker, and receipts.'))
                            ->columnSpanFull()
                            ->getUploadedFileNameForStorageUsing(fn ($file) => 'Logo.'.$file->getClientOriginalExtension())
                            ->nullable(),
                    ]),

                Section::make(__('Store Homepage'))
                    ->description(__('Optional — customize display mode, intro text, primary WhatsApp contact, and operating hours displayed on your public storefront page.'))
                    ->columns(2)
                    ->schema([
                        Select::make('store_mode')
                            ->label('Store Mode / Business Type')
                            ->options(fn (): array => [
                                'service' => __('Repair Service & Store'),
                                'retail' => __('Retail Store / Non-Repair (Products & POS)'),
                            ])
                            ->default(fn (): string => tenant_store_mode())
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText(__('Business type is set from Central Panel and is permanent (read-only).'))
                            ->columnSpanFull(),

                        TextInput::make('store_tagline')
                            ->label('Short Tagline')
                            ->placeholder(__('Professional Repair Solutions & Trusted Spare Parts'))
                            ->maxLength(120),

                        TextInput::make('store_operating_hours')
                            ->label('Operating Hours')
                            ->placeholder(__('Monday - Saturday, 09:00 - 18:00'))
                            ->maxLength(100),

                        TextInput::make('store_whatsapp')
                            ->label('Primary WhatsApp Number')
                            ->tel()
                            ->prefix('+62')
                            ->placeholder('81234567890')
                            ->helperText(__('If left blank, automatically uses the phone number of the first active branch.')),

                        Textarea::make('store_description')
                            ->label('Short Store Description')
                            ->rows(3)
                            ->columnSpanFull()
                            ->placeholder(__('Fast, transparent, officially warranted device repair services and quality spare parts for your needs.')),
                    ]),
            ]);
    }
}
