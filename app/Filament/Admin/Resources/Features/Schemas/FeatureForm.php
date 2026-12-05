<?php

namespace App\Filament\Admin\Resources\Features\Schemas;

use App\Enums\TenantFeature;
use App\Services\DatabaseService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FeatureForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('code')
                    ->label('Code')
                    ->options(TenantFeature::class)
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('name')
                    ->label('Name')
                    ->required(),
                Select::make('type')
                    ->label('Type')
                    ->options(fn (): array => collect(app(DatabaseService::class)->getEnumValues('features', 'type'))
                        ->map(fn (string $value): string => match ($value) {
                            'limit' => __('Limit'),
                            'boolean' => __('Boolean'),
                            default => __(ucfirst($value)),
                        })
                        ->all())
                    ->required(),
                Textarea::make('description')
                    ->label('Description')
                    ->columnSpanFull(),
            ]);
    }
}
