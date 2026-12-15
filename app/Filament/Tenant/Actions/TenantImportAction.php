<?php

namespace App\Filament\Tenant\Actions;

use App\Enums\TenantFeature;
use Closure;
use DateTimeInterface;
use Filament\Actions\Action;
use Filament\Actions\ImportAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use League\Csv\Bom;
use League\Csv\Reader as CsvReader;
use League\Csv\Writer as CsvWriter;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class TenantImportAction extends ImportAction
{
    protected bool $readingConvertedXlsx = false;

    protected int|Closure|null $lockedBranchId = null;

    protected array|Closure $extraOptions = [];

    protected function isImportFeatureEnabled(): bool
    {
        return (bool) tenant()?->hasFeatureCode(TenantFeature::DATA_IMPORT);
    }

    /**
     * Override authorization resolver (bukan hanya di setUp) agar pemanggilan ->authorize(...)
     * untuk RBAC oleh masing-masing halaman/importer tidak menimpa gerbang fitur DATA_IMPORT.
     */
    protected function resolveIsAuthorized(): bool
    {
        if (! $this->isImportFeatureEnabled()) {
            return false;
        }

        return parent::resolveIsAuthorized();
    }

    public function getAuthorizationResponse(): Response
    {
        if (! $this->isImportFeatureEnabled()) {
            return Response::deny(__('The Data Import feature is not active on your subscription plan.'));
        }

        return parent::getAuthorizationResponse();
    }

    public function lockedBranchId(int|Closure|null $branchId): static
    {
        $this->lockedBranchId = $branchId;

        return $this;
    }

    /**
     * Tambahkan opsi konteks dokumen (mis. goods_receipt_id) tanpa menimpa opsi inti tenant_key & locked_branch_id.
     */
    public function extraOptions(array|Closure $options): static
    {
        $this->extraOptions = $options;

        return $this;
    }

    /**
     * Ambil ID cabang yang dikunci secara eksplisit (mis. dari halaman Review Draft)
     * atau fallback ke cabang aktif pada session BranchSwitcher.
     */
    public function getLockedBranchId(): ?int
    {
        $explicit = $this->evaluate($this->lockedBranchId);
        if (filled($explicit)) {
            return (int) $explicit;
        }

        return session('current_branch_id') ? (int) session('current_branch_id') : null;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->authGuard('tenant');
        $this->options(function (): array {
            $extra = $this->evaluate($this->extraOptions);

            return [
                ...(is_array($extra) ? $extra : []),
                'tenant_key' => (string) tenant()->getTenantKey(),
                'locked_branch_id' => $this->getLockedBranchId(),
            ];
        });
        $this->maxRows(10000);

        $parentSchema = $this->schema;
        $this->schema(function (ImportAction $action) use ($parentSchema): array {
            $components = $action->evaluate($parentSchema);
            if (! is_array($components)) {
                throw new \RuntimeException('Expected parent import action schema to resolve to an array.');
            }

            $lockedBranchId = $action instanceof self ? $action->getLockedBranchId() : null;

            foreach ($components as $component) {
                if ($component instanceof FileUpload && $component->getName() === 'file') {
                    $component
                        ->placeholder(__('Upload a CSV or XLSX file'))
                        ->acceptedFileTypes([
                            ...($component->getAcceptedFileTypes() ?? []),
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ]);
                }

                // Kunci dropdown cabang di modal bila cabang sudah ditentukan oleh halaman/session aktif.
                if ($component instanceof Select && $component->getName() === 'branch_id' && filled($lockedBranchId)) {
                    $component
                        ->default($lockedBranchId)
                        ->disabled(true)
                        ->helperText(__('Locked to the currently active branch. The branch_code column in the file is optional.'));
                }
            }

            return $components;
        });

        $this->registerModalActions([
            Action::make('downloadExampleXlsx')
                ->label(__('Download example XLSX'))
                ->link()
                ->action(fn(): StreamedResponse => $this->streamExampleXlsx()),
            Action::make('downloadExample')
                ->label(__('Download example CSV'))
                ->link()
                ->action(fn(): StreamedResponse => $this->streamExampleCsv()),
        ]);

        $this->modalDescription(fn(ImportAction $action): Htmlable => new HtmlString(
            $action->getModalAction('downloadExampleXlsx')->toHtml()
                . ' &middot; '
                . $action->getModalAction('downloadExample')->toHtml()
        ));
    }

    public function getFileValidationRules(): array
    {
        $fileRules = [
            'extensions:csv,xlsx',
            'max:5120',
            fn(): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                if (! $value instanceof TemporaryUploadedFile || $value->getSize() > 5120 * 1024) {
                    return;
                }

                if ($this->isXlsxFile($value)) {
                    $allowedMimes = [
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/zip',
                        'application/octet-stream',
                    ];
                    if (filled($mime = $value->getMimeType()) && ! in_array($mime, $allowedMimes, true)) {
                        $fail(__('The XLSX file is invalid or unreadable.'));

                        return;
                    }

                    $error = $this->validateXlsxWorkbook($value);
                    if ($error !== null) {
                        $fail($error);
                    }

                    return;
                }

                $contents = $value->get();
                if (! is_string($contents) || ! mb_check_encoding($contents, 'UTF-8') || str_contains($contents, "\0")) {
                    $fail(__('Save the CSV file using UTF-8 encoding.'));
                } elseif (CsvReader::fromString($contents)->nth(1) === []) {
                    $fail(__('The spreadsheet needs at least one data row.'));
                }
            },
            fn(): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                if (! $value instanceof TemporaryUploadedFile) {
                    return;
                }

                $csvStream = $this->getUploadedFileStream($value);
                if (! $csvStream) {
                    return;
                }

                $csvReader = CsvReader::from($csvStream);
                if (filled($csvDelimiter = $this->getCsvDelimiter($csvReader))) {
                    $csvReader->setDelimiter($csvDelimiter);
                }

                $csvReader->setHeaderOffset($this->getHeaderOffset() ?? 0);
                $csvColumns = $csvReader->getHeader();

                $duplicateColumns = [];
                foreach (array_count_values($csvColumns) as $header => $count) {
                    if ($count > 1 && filled($header)) {
                        $duplicateColumns[] = $header;
                    }
                }

                if ($duplicateColumns !== []) {
                    $fail(trans_choice('filament-actions::import.modal.form.file.rules.duplicate_columns', count($duplicateColumns), [
                        'columns' => implode(', ', $duplicateColumns),
                    ]));
                }
            },
        ];

        foreach ($this->fileValidationRules as $rules) {
            $rules = $this->evaluate($rules);
            if (is_string($rules)) {
                $rules = explode('|', $rules);
            }
            $fileRules = [...$fileRules, ...$rules];
        }

        return $fileRules;
    }

    public function getUploadedFileStream(TemporaryUploadedFile $file)
    {
        $this->readingConvertedXlsx = $this->isXlsxFile($file);
        if (! $this->readingConvertedXlsx) {
            return parent::getUploadedFileStream($file);
        }

        $stream = fopen('php://temp', 'r+b');
        if ($stream === false) {
            return false;
        }

        try {
            $written = $this->withLocalXlsxPath($file, function (string $path) use ($stream): bool {
                $reader = new XlsxReader;
                $reader->open($path);

                try {
                    $headerWidth = null;
                    foreach ($reader->getSheetIterator() as $sheet) {
                        foreach ($sheet->getRowIterator() as $row) {
                            $values = $this->normalizeXlsxRow($row);
                            if (! $this->rowHasContent($values)) {
                                continue;
                            }

                            if ($headerWidth === null) {
                                $headerWidth = count($values);
                                fputcsv($stream, $values, ',', '"', '');

                                continue;
                            }

                            $padded = array_pad(array_slice($values, 0, $headerWidth), $headerWidth, '');
                            fputcsv($stream, $padded, ',', '"', '');
                        }

                        break; // Only read the first worksheet.
                    }

                    return $headerWidth !== null;
                } finally {
                    $reader->close();
                }
            });
        } catch (Throwable) {
            fclose($stream);

            return false;
        }

        if (! $written) {
            fclose($stream);

            return false;
        }

        rewind($stream);

        return $stream;
    }

    public function getCsvDelimiter(?CsvReader $reader = null): ?string
    {
        if ($this->readingConvertedXlsx) {
            return ',';
        }

        return parent::getCsvDelimiter($reader);
    }

    protected function isXlsxFile(TemporaryUploadedFile $file): bool
    {
        return strtolower($file->getClientOriginalExtension()) === 'xlsx';
    }

    protected function validateXlsxWorkbook(TemporaryUploadedFile $file): ?string
    {
        try {
            return $this->withLocalXlsxPath($file, function (string $path): ?string {
                $reader = new XlsxReader;
                $reader->open($path);

                try {
                    $hasSheet = false;
                    $hasHeader = false;
                    $hasDataRow = false;

                    foreach ($reader->getSheetIterator() as $sheet) {
                        $hasSheet = true;
                        foreach ($sheet->getRowIterator() as $row) {
                            if (! $this->rowHasContent($this->normalizeXlsxRow($row))) {
                                continue;
                            }
                            if (! $hasHeader) {
                                $hasHeader = true;

                                continue;
                            }
                            $hasDataRow = true;

                            break;
                        }

                        break; // Only inspect the first worksheet.
                    }

                    if (! $hasSheet || ! $hasHeader) {
                        return __('The XLSX worksheet is missing a header row.');
                    }

                    return $hasDataRow ? null : __('The spreadsheet needs at least one data row.');
                } finally {
                    $reader->close();
                }
            });
        } catch (Throwable) {
            return __('The XLSX file is invalid or unreadable.');
        }
    }

    /**
     * @template T
     *
     * @param  Closure(string): T  $callback
     * @return T
     */
    protected function withLocalXlsxPath(TemporaryUploadedFile $file, Closure $callback): mixed
    {
        $realPath = $file->getRealPath();
        if (is_string($realPath) && $realPath !== '' && is_file($realPath)) {
            return $callback($realPath);
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'xlsx-import-');
        if ($tempPath === false) {
            throw new \RuntimeException('Unable to allocate temporary file for XLSX import.');
        }

        try {
            $source = parent::getUploadedFileStream($file);
            if (! is_resource($source)) {
                throw new \RuntimeException('Unable to read uploaded XLSX stream.');
            }
            $dest = fopen($tempPath, 'wb');
            try {
                stream_copy_to_stream($source, $dest);
            } finally {
                fclose($source);
                fclose($dest);
            }

            return $callback($tempPath);
        } finally {
            @unlink($tempPath);
        }
    }

    /**
     * @return list<string>
     */
    protected function normalizeXlsxRow(Row $row): array
    {
        return array_values(array_map(static function (mixed $value): string {
            if ($value === null) {
                return '';
            }
            if (is_bool($value)) {
                return $value ? 'true' : 'false';
            }
            if ($value instanceof DateTimeInterface) {
                return $value->format('Y-m-d');
            }

            return (string) $value;
        }, $row->toArray()));
    }

    /**
     * @param  list<string>  $values
     */
    protected function rowHasContent(array $values): bool
    {
        foreach ($values as $value) {
            if (trim($value) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{0: list<string>, 1: list<list<string>>}
     */
    protected function buildExampleTable(): array
    {
        abort_unless(
            $this->isImportFeatureEnabled(),
            403,
            __('The Data Import feature is not active on your subscription plan.')
        );

        $columns = $this->getImporter()::getColumns();
        $headers = array_values(array_map(fn($column): string => $column->getExampleHeader(), $columns));
        $examples = array_map(fn($column): array => $column->getExamples(), $columns);
        $rowCount = $examples !== [] ? max(array_map('count', $examples)) : 0;

        $rows = [];
        for ($i = 0; $i < $rowCount; $i++) {
            $rows[] = array_values(array_map(fn(array $values): string => (string) ($values[$i] ?? ''), $examples));
        }

        return [$headers, $rows];
    }

    protected function exampleFileBaseName(): string
    {
        return (string) str($this->getImporter())->classBasename()->kebab();
    }

    protected function streamExampleCsv(): StreamedResponse
    {
        [$headers, $rows] = $this->buildExampleTable();
        $csv = CsvWriter::fromString()->setDelimiter(';')->setOutputBOM(Bom::Utf8);
        $csv->insertOne($headers);
        $csv->insertAll($rows);

        return response()->streamDownload(fn() => print($csv->toString()), $this->exampleFileBaseName() . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function streamExampleXlsx(): StreamedResponse
    {
        [$headers, $rows] = $this->buildExampleTable();

        return response()->streamDownload(function () use ($headers, $rows): void {
            $tempPath = tempnam(sys_get_temp_dir(), 'example-xlsx-');
            try {
                $writer = new XlsxWriter;
                $writer->openToFile($tempPath);
                $writer->addRow(Row::fromValues($headers));
                foreach ($rows as $row) {
                    $writer->addRow(Row::fromValues($row));
                }
                $writer->close();
                readfile($tempPath);
            } finally {
                if (is_string($tempPath)) {
                    @unlink($tempPath);
                }
            }
        }, $this->exampleFileBaseName() . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
