<?php

namespace App\Filament\Tenant\Imports;

use Filament\Actions\Imports\ContentGenerators\CsvImportFailureContentGenerator;
use Filament\Actions\Imports\Downloaders\Contracts\Downloader;
use Filament\Actions\Imports\Models\FailedImportRow;
use Filament\Actions\Imports\Models\Import;
use League\Csv\Writer as CsvWriter;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use SplTempFileObject;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantFailedRowsDownloader implements Downloader
{
    public function __invoke(Import $import): StreamedResponse
    {
        $baseName = __('filament-actions::import.failure_csv.file_name', [
            'import_id' => $import->getKey(),
            'csv_name' => (string) str($import->file_name)->beforeLast('.')->remove('.'),
        ]);

        if (str_ends_with(strtolower($import->file_name), '.xlsx')) {
            return $this->streamXlsx($import, $baseName);
        }

        return $this->streamCsv($import, $baseName);
    }

    protected function streamCsv(Import $import, string $baseName): StreamedResponse
    {
        $csv = CsvWriter::createFromFileObject(new SplTempFileObject)->setDelimiter(';');
        app(CsvImportFailureContentGenerator::class)($import, $csv);

        return response()->streamDownload(function () use ($csv): void {
            foreach ($csv->chunk(1000) as $offset => $chunk) {
                echo $chunk;
                if ($offset % 1000) {
                    flush();
                }
            }
        }, $baseName.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function streamXlsx(Import $import, string $baseName): StreamedResponse
    {
        return response()->streamDownload(function () use ($import): void {
            $tempPath = tempnam(sys_get_temp_dir(), 'failed-xlsx-');
            try {
                $writer = new XlsxWriter;
                $writer->openToFile($tempPath);

                $preventFormulaInjection = $import->importer::shouldPreventFormulaInjection();
                /** @var ?FailedImportRow $firstFailedRow */
                $firstFailedRow = $import->failedRows()->first();

                $headers = $firstFailedRow ? array_keys($firstFailedRow->data) : [];
                $headers[] = __('filament-actions::import.failure_csv.error_header');
                $writer->addRow(Row::fromValues(array_map(
                    fn (mixed $cell): string => $this->sanitizeCell($cell, $preventFormulaInjection),
                    $headers,
                )));

                $import->failedRows()
                    ->lazyById(100)
                    ->each(function (FailedImportRow $failedRow) use ($writer, $preventFormulaInjection): void {
                        $cells = [
                            ...array_values($failedRow->data),
                            $failedRow->validation_error ?? __('filament-actions::import.failure_csv.system_error'),
                        ];
                        $writer->addRow(Row::fromValues(array_map(
                            fn (mixed $cell): string => $this->sanitizeCell($cell, $preventFormulaInjection),
                            $cells,
                        )));
                    });

                $writer->close();
                readfile($tempPath);
            } finally {
                if (is_string($tempPath)) {
                    @unlink($tempPath);
                }
            }
        }, $baseName.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    protected function sanitizeCell(mixed $cell, bool $preventFormulaInjection): string
    {
        $value = $cell === null ? '' : (string) $cell;
        if (! $preventFormulaInjection || $value === '') {
            return $value;
        }
        if (in_array($value[0], ['-', '+'], strict: true) && is_numeric($value)) {
            return $value;
        }
        if (in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], strict: true)) {
            return "'".$value;
        }

        return $value;
    }
}
