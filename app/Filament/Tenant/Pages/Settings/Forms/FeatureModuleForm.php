<?php

namespace App\Filament\Tenant\Pages\Settings\Forms;

use App\Enums\TenantFeature;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class FeatureModuleForm
{
    public static function make(Collection $featureLimits): ?Tab
    {
        if ($featureLimits->isEmpty()) {
            return null;
        }

        $availableFeatureCodes = $featureLimits->pluck('feature_code')->all();
        $featureToggleComponents = [
            TextEntry::make('core_module_warning')
                ->hiddenLabel()
                ->columnSpanFull()
                ->visible(function (Get $get) use ($availableFeatureCodes): bool {
                    if (tenant_is_retail() && in_array(TenantFeature::POS->value, $availableFeatureCodes, true)) {
                        return ! filter_var($get('feature_toggle_' . TenantFeature::POS->value), FILTER_VALIDATE_BOOLEAN);
                    }

                    if (tenant_has_service_module() && in_array(TenantFeature::MAX_MONTHLY_REPAIR->value, $availableFeatureCodes, true)) {
                        return ! filter_var($get('feature_toggle_' . TenantFeature::MAX_MONTHLY_REPAIR->value), FILTER_VALIDATE_BOOLEAN);
                    }

                    return false;
                })
                ->state(function (): HtmlString {
                    $message = tenant_is_retail()
                        ? 'Peringatan: Anda menonaktifkan fitur <strong>Kasir Penjualan Ritel (POS)</strong>. POS adalah modul inti untuk Toko Ritel — tanpa POS, menu kasir penjualan tidak akan tersedia.'
                        : 'Peringatan: Anda menonaktifkan <strong>Maksimal Servis per Bulan</strong>. Menonaktifkan fitur ini akan menghentikan pembuatan tiket servis baru.';

                    return new HtmlString(
                        '<div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-600/50 dark:bg-amber-950/40 dark:text-amber-200">'
                        . $message
                        . '</div>'
                    );
                }),
        ];

        foreach ($featureLimits as $limit) {
            $enum = TenantFeature::tryFrom($limit->feature_code);
            $label = $enum?->getLabel() ?? Str::title(str_replace('_', ' ', $limit->feature_code));

            if ($limit->feature_type === 'limit' && $limit->max_value !== null && $limit->max_value !== '') {
                $displayMax = strtolower((string) $limit->max_value) === 'unlimited' ? 'Unlimited' : $limit->max_value;
                $label .= " (Max: {$displayMax})";
            }

            $toggle = Toggle::make('feature_toggle_' . $limit->feature_code)
                ->label($label);

            if ($enum) {
                $toggle->helperText($enum->getDescription());
            }

            if (in_array($limit->feature_code, [TenantFeature::POS->value, TenantFeature::MAX_MONTHLY_REPAIR->value], true)) {
                $toggle->live();
            }

            $featureToggleComponents[] = $toggle;
        }

        return Tab::make('Fitur & Modul')
            ->icon(Heroicon::OutlinedPuzzlePiece)
            ->schema([
                Section::make('Feature Configuration')
                    ->description('Aktifkan atau nonaktifkan modul/fitur yang tersedia dari paket Anda untuk tenant ini.')
                    ->headerActions([
                        Action::make('selectAllFeatures')
                            ->label('Select All')
                            ->icon('heroicon-o-check-circle')
                            ->action(function ($set) use ($availableFeatureCodes) {
                                foreach ($availableFeatureCodes as $code) {
                                    $set('feature_toggle_' . $code, true);
                                }
                            }),
                        Action::make('deselectAllFeatures')
                            ->label('Deselect All')
                            ->icon('heroicon-o-x-circle')
                            ->color('danger')
                            ->action(function ($set) use ($availableFeatureCodes) {
                                foreach ($availableFeatureCodes as $code) {
                                    $set('feature_toggle_' . $code, false);
                                }
                            }),
                    ])
                    ->columns(3)
                    ->schema($featureToggleComponents),
            ]);
    }
}
