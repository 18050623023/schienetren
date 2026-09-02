<?php

namespace App\Filament\Admin\Resources\TopupPackages\Pages;

use App\Filament\Admin\Resources\TopupPackages\TopupPackageResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTopupPackage extends EditRecord
{
    protected static string $resource = TopupPackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
