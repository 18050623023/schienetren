<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\CmsPortfolios\Pages;

use App\Filament\Tenant\Resources\CmsPortfolios\CmsPortfolioResource;
use App\Models\Tenant\Cms\CmsPortfolio;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Route;

class EditCmsPortfolio extends EditRecord
{
    protected static string $resource = CmsPortfolioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewPublic')
                ->label(__('View on Website'))
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(function (): string {
                    /** @var CmsPortfolio $record */
                    $record = $this->getRecord();

                    return url('/portfolio/'.$record->slug);
                }, shouldOpenInNewTab: true)
                ->visible(function (): bool {
                    /** @var CmsPortfolio $record */
                    $record = $this->getRecord();

                    return $record->isPublished() && Route::has('tenant.portfolio.show');
                }),

            DeleteAction::make(),
        ];
    }
}
