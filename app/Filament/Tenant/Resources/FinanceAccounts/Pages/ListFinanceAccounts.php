<?php

namespace App\Filament\Tenant\Resources\FinanceAccounts\Pages;

use App\Filament\Tenant\Resources\FinanceAccountCategories\FinanceAccountCategoryResource;
use App\Filament\Tenant\Resources\FinanceAccounts\FinanceAccountResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFinanceAccounts extends ListRecords
{
    protected static string $resource = FinanceAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manageCategories')
                ->label(fn (): string => __('Manage Categories'))
                ->icon('heroicon-o-tag')
                ->color('gray')
                ->url(fn () => FinanceAccountCategoryResource::getUrl('index')),
            CreateAction::make(),
        ];
    }
}
