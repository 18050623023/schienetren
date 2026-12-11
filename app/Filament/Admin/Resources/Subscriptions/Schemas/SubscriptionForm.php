<?php

namespace App\Filament\Admin\Resources\Subscriptions\Schemas;

use App\Services\DatabaseService;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SubscriptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('User')
                    ->required()
                    ->preload()
                    ->relationship('user', 'name')
                    ->searchable(),
                Select::make('plan_id')
                    ->label('Plan')
                    ->relationship('plan', 'name')
                    ->required()
                    ->preload(),
                Select::make('status')
                    ->label('Status')
                    ->required()
                    ->options(fn (): array => collect(app(DatabaseService::class)->getEnumValues('subscriptions', 'status'))
                        ->map(fn (string $value): string => match ($value) {
                            'pending' => __('Pending'),
                            'active' => __('Active'),
                            'in_grace_period' => __('In Grace Period'),
                            'cancelled' => __('Cancelled'),
                            'suspended' => __('Suspended'),
                            'expired' => __('Expired'),
                            'scheduled' => __('Scheduled'),
                            default => __(str($value)->replace('_', ' ')->title()->toString()),
                        })
                        ->all())
                    ->default('pending'),

                Toggle::make('auto_renew')
                    ->label('Auto Renew')
                    ->required(),
                DateTimePicker::make('starts_at')
                    ->label('Starts At'),
                DateTimePicker::make('ends_at')
                    ->label('Ends At'),
                DateTimePicker::make('grace_period_ends_at')
                    ->label('Grace Period Ends At'),
            ]);
    }
}
