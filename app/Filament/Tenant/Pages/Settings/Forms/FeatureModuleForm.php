<?php

namespace App\Filament\Tenant\Pages\Settings\Forms;

use App\Enums\TenantFeature;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
        $limitsByGroup = [];

        foreach ($featureLimits as $limit) {
            $enum = TenantFeature::tryFrom($limit->feature_code);
            $groupKey = $enum?->moduleGroup() ?? 'other';
            $limitsByGroup[$groupKey][] = $limit;
        }

        $groupMeta = TenantFeature::moduleGroups();
        $groupMeta['other'] = [
            'label' => __('Other Features'),
            'description' => __('Additional features included in your subscription plan.'),
            'icon' => 'heroicon-o-puzzle-piece',
        ];

        $sections = [
            TextEntry::make('core_module_warning')
                ->hiddenLabel()
                ->columnSpanFull()
                ->visible(function (Get $get) use ($availableFeatureCodes): bool {
                    if (tenant_is_retail() && in_array(TenantFeature::POS->value, $availableFeatureCodes, true)) {
                        return ! filter_var($get('feature_toggle_'.TenantFeature::POS->value), FILTER_VALIDATE_BOOLEAN);
                    }

                    if (tenant_has_service_module() && in_array(TenantFeature::MAX_MONTHLY_REPAIR->value, $availableFeatureCodes, true)) {
                        return ! filter_var($get('feature_toggle_'.TenantFeature::MAX_MONTHLY_REPAIR->value), FILTER_VALIDATE_BOOLEAN);
                    }

                    return false;
                })
                ->state(function (): HtmlString {
                    $message = tenant_is_retail()
                        ? __('Warning: You are disabling <strong>Retail POS Cashier</strong>. POS is the core module for Retail Stores — without POS, the cashier menu will not be available.')
                        : __('Warning: You are disabling <strong>Max Monthly Repairs</strong>. Disabling this feature will stop new repair ticket creation.');

                    return new HtmlString(
                        '<div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-600/50 dark:bg-amber-950/40 dark:text-amber-200">'
                        .$message
                        .'</div>'
                    );
                }),
        ];

        foreach ($groupMeta as $groupKey => $meta) {
            $groupLimits = $limitsByGroup[$groupKey] ?? [];
            if (empty($groupLimits)) {
                continue;
            }

            $groupCodes = array_map(fn ($limit) => $limit->feature_code, $groupLimits);
            $groupComponents = [];

            // Banner peringatan HR Lifecycle (berlaku universal di mode Servis maupun Ritel)
            if ($groupKey === 'hr' && in_array(TenantFeature::EMPLOYEE->value, $availableFeatureCodes, true)) {
                $groupComponents[] = TextEntry::make('hr_employee_disabled_warning')
                    ->hiddenLabel()
                    ->columnSpanFull()
                    ->visible(fn (Get $get): bool => ! filter_var($get('feature_toggle_'.TenantFeature::EMPLOYEE->value), FILTER_VALIDATE_BOOLEAN))
                    ->state(fn (): HtmlString => new HtmlString(
                        '<div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-600/50 dark:bg-amber-950/40 dark:text-amber-200">'
                        .__('Notice: Disabling <strong>Employee Data</strong> will automatically disable all HR Lifecycle features (Attendance, Geofencing, Shifts, Holidays, Leave, and Payroll) as well as employee-based staff/technician assignments.')
                        .'</div>'
                    ));
            }

            foreach ($groupLimits as $limit) {
                $enum = TenantFeature::tryFrom($limit->feature_code);
                $label = $enum?->getLabel() ?? Str::title(str_replace('_', ' ', $limit->feature_code));

                if ($limit->feature_type === 'limit' && $limit->max_value !== null && $limit->max_value !== '') {
                    $displayMax = strtolower((string) $limit->max_value) === 'unlimited' ? 'Unlimited' : $limit->max_value;
                    $label .= " (Max: {$displayMax})";
                }

                $toggle = Toggle::make('feature_toggle_'.$limit->feature_code)
                    ->label($label)
                    ->dehydrated(true);

                if ($enum) {
                    $toggle->helperText($enum->getDescription());
                }

                $dependents = $enum ? $enum->dependentFeatures() : [];
                $needsLive = ! empty($dependents)
                    || in_array($limit->feature_code, [TenantFeature::POS->value, TenantFeature::MAX_MONTHLY_REPAIR->value], true);

                if ($needsLive) {
                    $toggle->live();
                }

                if (! empty($dependents)) {
                    $dependentCodes = array_values(array_intersect(
                        array_map(fn (TenantFeature $dep) => $dep->value, $dependents),
                        $availableFeatureCodes
                    ));

                    if (! empty($dependentCodes)) {
                        $toggle->afterStateUpdated(function ($state, Set $set) use ($dependentCodes): void {
                            if (! filter_var($state, FILTER_VALIDATE_BOOLEAN)) {
                                foreach ($dependentCodes as $depCode) {
                                    $set('feature_toggle_'.$depCode, false);
                                }
                            }
                        });
                    }
                }

                $parent = $enum?->parentFeature();
                if ($parent && in_array($parent->value, $availableFeatureCodes, true)) {
                    $ancestorCodes = [];
                    $cursor = $parent;
                    while ($cursor !== null) {
                        if (in_array($cursor->value, $availableFeatureCodes, true)) {
                            $ancestorCodes[] = $cursor->value;
                        }
                        $cursor = $cursor->parentFeature();
                    }

                    $toggle->disabled(function (Get $get) use ($ancestorCodes): bool {
                        foreach ($ancestorCodes as $ancestorCode) {
                            if (! filter_var($get('feature_toggle_'.$ancestorCode), FILTER_VALIDATE_BOOLEAN)) {
                                return true;
                            }
                        }

                        return false;
                    });
                }

                $groupComponents[] = $toggle;
            }

            $sections[] = Section::make(__($meta['label']))
                ->description(__($meta['description']))
                ->icon($meta['icon'])
                ->columnSpanFull()
                ->compact()
                ->headerActions([
                    Action::make('enableGroup_'.$groupKey)
                        ->label(fn (): string => __('Enable Module'))
                        ->icon('heroicon-o-check-circle')
                        ->size('xs')
                        ->action(function (Set $set) use ($groupCodes, $availableFeatureCodes): void {
                            foreach ($groupCodes as $code) {
                                $enum = TenantFeature::tryFrom($code);
                                $cursor = $enum?->parentFeature();
                                while ($cursor !== null) {
                                    if (in_array($cursor->value, $availableFeatureCodes, true)) {
                                        $set('feature_toggle_'.$cursor->value, true);
                                    }
                                    $cursor = $cursor->parentFeature();
                                }
                                $set('feature_toggle_'.$code, true);
                            }
                        }),
                    Action::make('disableGroup_'.$groupKey)
                        ->label(fn (): string => __('Disable Module'))
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->size('xs')
                        ->action(function (Set $set) use ($groupCodes, $availableFeatureCodes): void {
                            foreach ($groupCodes as $code) {
                                $set('feature_toggle_'.$code, false);
                                $enum = TenantFeature::tryFrom($code);
                                foreach ($enum?->dependentFeatures() ?? [] as $dep) {
                                    if (in_array($dep->value, $availableFeatureCodes, true)) {
                                        $set('feature_toggle_'.$dep->value, false);
                                    }
                                }
                            }
                        }),
                ])
                ->columns(3)
                ->schema($groupComponents);
        }

        return Tab::make(__('Features & Modules'))
            ->icon(Heroicon::OutlinedPuzzlePiece)
            ->schema([
                Section::make(__('Feature Configuration'))
                    ->description(__('Enable or disable modules/features available from your plan for this tenant.'))
                    ->headerActions([
                        Action::make('selectAllFeatures')
                            ->label(fn (): string => __('Select All'))
                            ->icon('heroicon-o-check-circle')
                            ->action(function (Set $set) use ($availableFeatureCodes) {
                                foreach ($availableFeatureCodes as $code) {
                                    $set('feature_toggle_'.$code, true);
                                }
                            }),
                        Action::make('deselectAllFeatures')
                            ->label(fn (): string => __('Deselect All'))
                            ->icon('heroicon-o-x-circle')
                            ->color('danger')
                            ->action(function (Set $set) use ($availableFeatureCodes) {
                                foreach ($availableFeatureCodes as $code) {
                                    $set('feature_toggle_'.$code, false);
                                }
                            }),
                    ])
                    ->schema($sections),
            ]);
    }
}
