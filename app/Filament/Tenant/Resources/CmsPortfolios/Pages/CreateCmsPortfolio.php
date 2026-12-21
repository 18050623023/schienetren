<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\CmsPortfolios\Pages;

use App\Filament\Tenant\Resources\CmsPortfolios\CmsPortfolioResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCmsPortfolio extends CreateRecord
{
    protected static string $resource = CmsPortfolioResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
