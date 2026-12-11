<?php

namespace App\Filament\Tenant\Resources\FinanceAccountCategories;

use App\Enums\TenantFeature;
use App\Models\Tenant\FinanceAccountCategory;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
// use Filament\Forms\Form;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class FinanceAccountCategoryResource extends Resource
{
    protected static ?string $model = FinanceAccountCategory::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    // Sembunyikan dari sidebar karena diakses via tombol di halaman Finance Accounts
    protected static bool $shouldRegisterNavigation = false;

    public static function getModelLabel(): string
    {
        return __('Account Category');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Account Categories');
    }

    public static function canViewAny(): bool
    {
        return tenant()->hasFeatureCode(TenantFeature::FINANCE_ADVANCE);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Forms\Components\TextInput::make('name')
                    ->label('Category Name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('type')
                    ->label('Type')
                    ->options(fn (): array => [
                        'asset' => __('Asset'),
                        'liability' => __('Liability'),
                        'equity' => __('Equity'),
                        'revenue' => __('Revenue'),
                        'expense' => __('Expense'),
                    ])
                    ->required(),
                Forms\Components\TextInput::make('code_prefix')
                    ->label('Code Prefix')
                    ->maxLength(255),
                Forms\Components\TextInput::make('description')
                    ->columnSpanFull()
                    ->label('Description')
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Category Name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'asset' => __('Asset'),
                        'liability' => __('Liability'),
                        'equity' => __('Equity'),
                        'revenue' => __('Revenue'),
                        'expense' => __('Expense'),
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'asset' => 'success',
                        'liability' => 'danger',
                        'equity' => 'warning',
                        'revenue' => 'info',
                        'expense' => 'danger',
                        default => 'gray',
                    })
                    ->searchable(),
                Tables\Columns\TextColumn::make('code_prefix')
                    ->label('Code Prefix')
                    ->searchable(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, FinanceAccountCategory $record) {
                        if ($record->accounts()->exists()) {
                            Notification::make()
                                ->danger()
                                ->title(__('Failed to Delete'))
                                ->body(__('This category is currently used by finance accounts.'))
                                ->send();

                            $action->cancel();
                        }
                    }),
                RestoreAction::make(),
                ForceDeleteAction::make()
                    ->before(function (ForceDeleteAction $action, FinanceAccountCategory $record) {
                        if ($record->accounts()->withTrashed()->exists()) {
                            Notification::make()
                                ->danger()
                                ->title(__('Failed to Delete'))
                                ->body(__('This category is currently used by finance accounts.'))
                                ->send();

                            $action->cancel();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([]),
            ]);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageFinanceAccountCategories::route('/'),
        ];
    }
}
