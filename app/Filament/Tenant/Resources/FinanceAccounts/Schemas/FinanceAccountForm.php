<?php

namespace App\Filament\Tenant\Resources\FinanceAccounts\Schemas;

use App\Models\Tenant\FinanceAccountCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class FinanceAccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                TextInput::make('name')
                    ->label('Account Name')
                    ->required()
                    ->maxLength(255),
                Select::make('finance_account_category_id')
                    ->label('Account Category')
                    ->relationship('category', 'name')
                    ->preload()
                    ->required()
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(function (Set $set, Get $get, $state, ?string $old) {
                        if ($state) {
                            $category = FinanceAccountCategory::find($state);
                            if ($category && $category->code_prefix) {
                                $currentCode = $get('code');
                                if (empty($currentCode)) {
                                    $set('code', $category->code_prefix);
                                } elseif ($old) {
                                    $oldCategory = FinanceAccountCategory::find($old);
                                    if ($oldCategory && $oldCategory->code_prefix && str_starts_with($currentCode, $oldCategory->code_prefix)) {
                                        $newCode = $category->code_prefix.substr($currentCode, strlen($oldCategory->code_prefix));
                                        $set('code', $newCode);
                                    }
                                }
                            }
                        }
                    })
                    ->createOptionForm([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Category Name')
                                    ->required()
                                    ->maxLength(255),
                                Select::make('type')
                                    ->label('Type')
                                    ->options(fn (): array => [
                                        'asset' => __('Asset'),
                                        'liability' => __('Liability'),
                                        'equity' => __('Equity'),
                                        'revenue' => __('Revenue'),
                                        'expense' => __('Expense'),
                                    ])
                                    ->required(),
                                TextInput::make('code_prefix')
                                    ->label('Code Prefix')
                                    ->maxLength(255),
                                Textarea::make('description')
                                    ->columnSpanFull()
                                    ->label('Description')
                                    ->maxLength(65535),
                            ]),
                    ]),
                TextInput::make('code')
                    ->label('Account Code')
                    ->required()
                    ->live()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->afterStateUpdated(function (Set $set, Get $get) {
                        if (empty($get('finance_account_category_id'))) {
                            Notification::make()
                                ->danger()
                                ->title(__('Account category cannot be empty'))
                                ->send();
                            $set('code', null);
                        }
                    }),
                Textarea::make('description')
                    ->label('Description')
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
            ]);
    }
}
