<?php

namespace App\Filament\Admin\Resources\TopupPackages\Pages;

use App\Filament\Admin\Resources\TopupPackages\TopupPackageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTopupPackages extends ListRecords
{
    protected static string $resource = TopupPackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
