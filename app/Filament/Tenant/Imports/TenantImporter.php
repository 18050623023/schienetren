<?php

namespace App\Filament\Tenant\Imports;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Support\AuditStockOpnameHelper;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockOpname;
use Filament\Actions\ActionGroup;
use Filament\Actions\Imports\Downloaders\Contracts\Downloader;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;

abstract class TenantImporter extends Importer
{
    protected static bool $shouldPreventFormulaInjection = true;

    /**
     * Bungkus Import Initial Stock (Non-SN) dan Import Serial Numbers (SN) dalam 1 dropdown Import
     * agar header halaman ListStocks, CreateStockOpname, dan ViewInitialStock tetap rapi.
     */
    public static function makeInitialImportGroup(?int $lockedBranchId = null): ActionGroup
    {
        return ActionGroup::make([
            InitialStockImporter::makeAction($lockedBranchId),
            InitialSerialImporter::makeAction($lockedBranchId),
        ])
            ->label(__('Import'))
            ->icon('heroicon-o-arrow-up-tray')
            ->color('gray')
            ->button();
    }

    protected function assertTenantMatches(): void
    {
        if (! tenant() || (string) tenant()->getTenantKey() !== ($this->options['tenant_key'] ?? null)) {
            throw new RowImportFailedException(__('Import tenant does not match.'));
        }

        // Validasi ulang fitur DATA_IMPORT di sisi worker queue agar job yang telanjur antre
        // atau dipanggil langsung tetap tertahan ketika toggle/paket fitur dinonaktifkan.
        if (! tenant()->hasFeatureCode(TenantFeature::DATA_IMPORT)) {
            throw new RowImportFailedException(__('The Data Import feature is not active on your subscription plan.'));
        }
    }

    protected static function branchOptionFormComponent(): Select
    {
        return Select::make('branch_id')
            ->label(__('Target Branch'))
            ->options(fn (): array => Branch::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all())
            ->default(fn (): ?int => session('current_branch_id') ? (int) session('current_branch_id') : null)
            ->disabled(fn (): bool => filled(session('current_branch_id')))
            ->dehydrated(true)
            ->searchable()
            ->placeholder(__('Use branch_code column from file (multi-branch)'))
            ->helperText(fn (): string => filled(session('current_branch_id'))
                ? __('Locked to the currently active branch. The branch_code column in the file is optional.')
                : __('Select one branch for single-branch import, or leave empty to use the branch_code column in the file.'));
    }

    protected function resolveBranch(?string $branchCode): Branch
    {
        $branchCode = $branchCode === null ? null : trim($branchCode);
        if ($branchCode === '') {
            $branchCode = null;
        }

        $scopedBranchId = ($this->options['locked_branch_id'] ?? null) ?: ($this->options['branch_id'] ?? null);
        if (filled($scopedBranchId)) {
            $branch = Branch::withTrashed()->find((int) $scopedBranchId);
            if (! $branch || $branch->trashed() || ! $branch->is_active) {
                throw new RowImportFailedException(__('Selected branch is inactive or no longer available.'));
            }
            if ($branchCode !== null && $branchCode !== $branch->code) {
                throw new RowImportFailedException(__('Branch ":given" does not match the selected branch ":selected".', [
                    'given' => $branchCode,
                    'selected' => $branch->code,
                ]));
            }

            return $branch;
        }

        if ($branchCode === null) {
            throw new RowImportFailedException(__('Branch code is required when no target branch is selected.'));
        }

        $branches = Branch::withTrashed()->where('code', $branchCode)->limit(2)->get();
        if ($branches->count() > 1) {
            throw new RowImportFailedException(__('Ambiguous branch code ":branch": more than one match exists.', ['branch' => $branchCode]));
        }
        $branch = $branches->first();
        if (! $branch || $branch->trashed() || ! $branch->is_active) {
            throw new RowImportFailedException(__('Active branch ":branch" was not found.', ['branch' => $branchCode]));
        }

        return $branch;
    }

    /**
     * Ambil atau buat tepat 1 dokumen Draft StockOpname (type = 'initial', status = 'draft')
     * per cabang sebagai satu-satunya source of truth untuk Tahap 2 (Stok Awal) & Tahap 3 (Serial Awal).
     * Cabang yang sudah pernah posting initial stock atau sudah memiliki saldo aktif ditolak.
     */
    protected function resolveOrCreateInitialDraft(Branch $branch): StockOpname
    {
        $alreadyPosted = StockOpname::where('branch_id', $branch->id)
            ->where('type', 'initial')
            ->where('status', 'posted')
            ->exists();

        if ($alreadyPosted) {
            throw new RowImportFailedException(__('Initial stock for branch ":branch" has already been posted.', [
                'branch' => $branch->code,
            ]));
        }

        $hasActiveStock = Stock::where('branch_id', $branch->id)
            ->where('stock', '>', 0)
            ->exists();

        if ($hasActiveStock) {
            throw new RowImportFailedException(__('Branch ":branch" already has an active stock balance.', [
                'branch' => $branch->code,
            ]));
        }

        $draft = StockOpname::where('branch_id', $branch->id)
            ->where('type', 'initial')
            ->where('status', 'draft')
            ->lockForUpdate()
            ->first();

        if ($draft) {
            if (Gate::forUser($this->import->user)->denies('update', $draft)) {
                throw new RowImportFailedException(__('You do not have permission to update Initial Stock draft.'));
            }

            return $draft;
        }

        if (Gate::forUser($this->import->user)->denies('create', StockOpname::class)) {
            throw new RowImportFailedException(__('You do not have permission to create Initial Stock draft.'));
        }

        return StockOpname::create([
            'branch_id' => $branch->id,
            'reference' => AuditStockOpnameHelper::generateReference(),
            'date' => now(),
            'notes' => __('Created via Initial Stock Import (:file)', ['file' => $this->import->file_name]),
            'type' => 'initial',
            'status' => 'draft',
            'created_by' => $this->import->user_id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function castMappedRow(array $data): array
    {
        $row = [];
        foreach ($this->getCachedColumns() as $column) {
            $name = $column->getName();
            $header = $this->columnMap[$name] ?? null;
            if (filled($header)) {
                $row[$name] = $column->castState($data[$header] ?? null);
            }
        }

        return $row;
    }

    public static function getFailedRowsDownloader(): Downloader
    {
        return app(TenantFailedRowsDownloader::class);
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $failed = $import->getFailedRowsCount();
        $summary = __(':successful rows imported, :failed rows failed.', [
            'successful' => $import->successful_rows,
            'failed' => $failed,
        ]);

        if ($failed === 0) {
            return $summary;
        }

        $reasons = $import->failedRows()
            ->selectRaw('validation_error, COUNT(*) as total')
            ->groupBy('validation_error')
            ->orderByDesc('total')
            ->get();

        if ($reasons->isEmpty()) {
            return $summary;
        }

        $top = $reasons->take(3)
            ->map(fn ($row): string => ($row->validation_error ?: __('Unknown error'))." ({$row->total}x)")
            ->implode('; ');
        $more = $reasons->count() - 3;
        if ($more > 0) {
            $format = str_ends_with(strtolower($import->file_name), '.xlsx') ? 'XLSX' : 'CSV';
            $top .= ' '.__('(+:count more in failed :format)', ['count' => $more, 'format' => $format]);
        }

        return $summary.' '.__('Reasons: :reasons', ['reasons' => $top]);
    }

    public static function modifyCompletedNotification(Notification $notification, Import $import): Notification
    {
        $failed = $import->getFailedRowsCount();
        if ($failed === 0) {
            return $notification->success();
        }

        return $import->successful_rows === 0
            ? $notification->danger()
            : $notification->warning();
    }
}
