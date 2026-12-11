<?php

namespace App\Filament\Portal\Resources\Businesses\Pages;

use App\Filament\Portal\Resources\Businesses\BusinessResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBusinesses extends ListRecords
{
    protected static string $resource = BusinessResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('Create New Business')),
        ];
    }
}
