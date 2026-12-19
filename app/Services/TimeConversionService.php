<?php

namespace App\Services;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;

class TimeConversionService
{
    /**
     * Konversi dari nilai dan satuan ke total hari
     *
     * @param  int  $value
     * @param  string  $unit  (hari, minggu, bulan, tahun)
     * @return int
     */
    public static function humanToDay($value, $unit)
    {
        $value = (int) $value;

        return match (strtolower(trim((string) $unit))) {
            'minggu', 'week', 'weeks' => $value * 7,
            'bulan', 'month', 'months' => $value * 30,
            'tahun', 'year', 'years' => $value * 360,
            default => $value,
        };
    }

    /**
     * Konversi dari total hari ke format human readable (nilai dan satuan)
     * Memprioritaskan satuan terbesar yang habis dibagi
     *
     * @param  int  $days
     * @return array ['value' => int, 'unit' => string]
     */
    public static function dayToHuman($days)
    {
        $days = (int) $days;

        if ($days > 0 && $days % 360 === 0) {
            return ['value' => $days / 360, 'unit' => 'tahun'];
        }

        if ($days > 0 && $days % 30 === 0) {
            return ['value' => $days / 30, 'unit' => 'bulan'];
        }

        if ($days > 0 && $days % 7 === 0) {
            return ['value' => $days / 7, 'unit' => 'minggu'];
        }

        return ['value' => $days, 'unit' => 'hari'];
    }

    public static function translateUnit(string $unit): string
    {
        $key = match (strtolower(trim($unit))) {
            'hari', 'day', 'days' => 'day',
            'minggu', 'week', 'weeks' => 'week',
            'bulan', 'month', 'months' => 'month',
            'tahun', 'year', 'years' => 'year',
            default => strtolower(trim($unit)),
        };

        return __($key);
    }

    /**
     * Format durasi hari menjadi label terjemahan ringkas (contoh: "3 bulan", "1 tahun", "7 hari").
     */
    public static function formatDays(int $days): ?string
    {
        if ($days <= 0) {
            return null;
        }

        $human = self::dayToHuman($days);

        return $human['value'].' '.self::translateUnit($human['unit']);
    }

    /**
     * Generate Filament form components for a duration field
     *
     * @param  string  $fieldName  The actual database column name (e.g. 'duration_in_days')
     * @param  string  $label  The label for the value input (e.g. 'Durasi')
     * @return \Filament\Forms\Components\Group
     */
    public static function makeDurationGrid(string $fieldName, string $label = 'Duration')
    {
        $valueField = $fieldName.'_value';
        $unitField = $fieldName.'_unit';

        return Group::make([
            Hidden::make($fieldName)
                ->dehydrateStateUsing(fn (Get $get) => self::humanToDay($get($valueField) ?? 0, $get($unitField) ?? 'hari')),

            Grid::make(2)->schema([
                TextInput::make($valueField)
                    ->label(fn (): string => __($label))
                    ->numeric()
                    ->required()
                    ->dehydrated(false)
                    ->afterStateHydrated(function (TextInput $component, $state, $record) use ($fieldName) {
                        if ($record && $record->{$fieldName} !== null) {
                            $human = self::dayToHuman($record->{$fieldName});
                            $component->state($human['value']);
                        }
                    }),
                Select::make($unitField)
                    ->label(fn (): string => __(':label Unit', ['label' => __($label)]))
                    ->options(fn (): array => [
                        'hari' => __('Day'),
                        'minggu' => __('Week'),
                        'bulan' => __('Month'),
                        'tahun' => __('Year'),
                    ])
                    ->default('bulan')
                    ->required()
                    ->dehydrated(false)
                    ->afterStateHydrated(function (Select $component, $state, $record) use ($fieldName) {
                        if ($record && $record->{$fieldName} !== null) {
                            $human = self::dayToHuman($record->{$fieldName});
                            $component->state($human['unit']);
                        }
                    }),
            ]),
        ]);
    }
}
