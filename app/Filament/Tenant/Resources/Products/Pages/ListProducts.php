<?php

namespace App\Filament\Tenant\Resources\Products\Pages;

use App\Filament\Tenant\Imports\ProductImporter;
use App\Filament\Tenant\Resources\Categories\CategoryResource;
use App\Filament\Tenant\Resources\Products\ProductResource;
use App\Filament\Tenant\Resources\Units\UnitResource;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;
use League\Csv\Bom;
use League\Csv\Reader;
use League\Csv\Writer;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('categories')
                ->label(__('Manage Categories'))
                ->icon('heroicon-o-chart-bar')
                ->url(CategoryResource::getUrl()),

            Action::make('units')
                ->label(__('Manage Units'))
                ->icon('heroicon-o-chart-bar')
                ->url(UnitResource::getUrl()),
            ImportAction::make()
                ->importer(ProductImporter::class)
                ->authGuard('tenant')
                ->authorize(fn(): bool => tenant() && auth('tenant')->user()?->canAny(['create:product', 'update:product']))
                ->options(fn(): array => ['tenant_key' => (string) tenant()->getTenantKey()])
                ->fileRules([
                    'extensions:csv',
                    'max:5120',
                    fn(): Closure => function (string $attribute, TemporaryUploadedFile $file, Closure $fail): void {
                        if ($file->getSize() > 5120 * 1024) {
                            return;
                        }
                        $contents = $file->get();
                        if (! is_string($contents) || ! mb_check_encoding($contents, 'UTF-8') || str_contains($contents, "\0")) {
                            $fail(__('Save the CSV file using UTF-8 encoding.'));
                        } elseif (Reader::fromString($contents)->nth(1) === []) {
                            $fail(__('The CSV needs at least one data row.'));
                        }
                    },
                ])
                ->maxRows(10000)
                ->registerModalActions([
                    Action::make('downloadExample')
                        ->label(__('filament-actions::import.modal.actions.download_example.label'))
                        ->link()
                        ->action(function (): StreamedResponse {
                            $columns = ProductImporter::getColumns();
                            $csv = Writer::fromString()->setDelimiter(';')->setOutputBOM(Bom::Utf8);
                            $csv->insertOne(array_map(fn($column): string => $column->getExampleHeader(), $columns));
                            $examples = array_map(fn($column): array => $column->getExamples(), $columns);
                            for ($i = 0, $rows = max(array_map('count', $examples)); $i < $rows; $i++) {
                                $csv->insertOne(array_map(fn(array $values): string => (string) ($values[$i] ?? ''), $examples));
                            }

                            return response()->streamDownload(fn() => print($csv->toString()), 'product-importer-example.csv', [
                                'Content-Type' => 'text/csv; charset=UTF-8',
                            ]);
                        }),
                ]),
            CreateAction::make(),
        ];
    }
}
