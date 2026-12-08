<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Imports\TenantImporter;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Actions\ActionStatus;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Support\ModalDescriptions;
use App\Filament\Tenant\Resources\StockOpnames\StockOpnameResource;
use App\Filament\Tenant\Resources\Stocks\StockResource;
use App\Models\Tenant\StockOpname;
use App\Models\Tenant\StockOpnameItemSerial;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Crypt;
use Livewire\Attributes\On;

class ViewInitialStock extends ViewRecord
{
    protected static string $resource = StockOpnameResource::class;

    // Segarkan ringkasan angka & status tombol Post setiap kali item draft diubah lewat RelationManager.
    #[On('stock-opname-items-updated')]
    public function refreshSummary(): void
    {
        $this->record->refresh();
    }

    public function getTitle(): string
    {
        /** @var StockOpname $record */
        $record = $this->record;
        $ref = $record->reference ?? "#{$record->id}";

        if ($record->type === 'initial') {
            return $record->status === 'draft'
                ? __('Review Initial Stock :ref', ['ref' => $ref])
                : __('Initial Stock :ref', ['ref' => $ref]);
        }

        return $record->status === 'draft'
            ? __('Review Stock Audit :ref', ['ref' => $ref])
            : __('Stock Audit :ref', ['ref' => $ref]);
    }

    public function getSubheading(): ?string
    {
        /** @var StockOpname $record */
        $record = $this->record;

        if ($record->status === 'draft' && $record->type === 'initial') {
            return __('Draft status — branch stock balance is still 0. Review, add, or edit items below, then click Post Initial Stock to activate balance.');
        }

        if ($record->status === 'draft' && $record->type === 'regular') {
            return __('Draft status — branch stock balance has NOT changed yet. Review discrepancies below, then click Post Audit to apply adjustments.');
        }

        if ($record->status === 'in_progress' && $record->type === 'regular') {
            return __('Audit counting is still in progress. Continue counting or cancel this session.');
        }

        return null;
    }

    /**
     * Header actions langsung terlihat di halaman Review (Post, Edit, Cancel) agar user tidak
     * perlu mencari aksi di menu titik tiga tabel.
     */
    protected function getHeaderActions(): array
    {
        /** @var StockOpname $record */
        $record = $this->record;
        $isInitial = $record->type === 'initial';
        $hasOpname = (bool) tenant()?->hasFeatureCode(TenantFeature::STOCK_OPNAME);

        return [
            Action::make('post')
                ->label($isInitial ? __('Post Initial Stock') : __('Post Audit'))
                ->icon('heroicon-s-arrow-up-on-square-stack')
                ->color('success')
                ->visible(fn (): bool => $record->status === 'draft' && ($isInitial || $hasOpname))
                ->requiresConfirmation()
                ->modalHeading($isInitial ? __('Confirm Posting Initial Stock') : __('Confirm Posting Stock Audit'))
                ->modalDescription(function () use ($record, $isInitial) {
                    $itemCount = $record->items()->count();

                    if ($isInitial) {
                        $totalQty = (int) $record->items()->sum('actual_qty');

                        return ModalDescriptions::initialStockPost($itemCount, $totalQty);
                    }

                    $discrepancyCount = $record->items()->where('difference', '!=', 0)->count();

                    return ModalDescriptions::stockAuditPost($itemCount, $discrepancyCount);
                })
                ->modalSubmitActionLabel($isInitial ? __('Yes, Post Initial Stock') : __('Yes, Post Audit'))
                ->action(function () use ($record): void {
                    ActionStatus::initialStockPost($record);
                    $this->record->refresh();
                    // Segarkan StockOpnameItemsRelationManager agar tombol mutasi langsung hilang tanpa reload manual.
                    $this->dispatch('stock-opname-status-updated');
                }),

            // Edit metadata header (Tanggal & Catatan) untuk Draft Initial Stock; item dikelola di tabel paginated di bawah.
            Action::make('edit_details')
                ->label(__('Edit Details'))
                ->icon('heroicon-o-pencil')
                ->color('gray')
                ->visible(fn (): bool => $isInitial && $record->status === 'draft' && StockOpnameResource::canEdit($record))
                ->fillForm(fn (): array => [
                    'date' => $record->date,
                    'notes' => $record->notes,
                ])
                ->schema([
                    DatePicker::make('date')
                        ->label(__('Date'))
                        ->required(),
                    Textarea::make('notes')
                        ->label(__('Notes'))
                        ->rows(3),
                ])
                ->action(function (array $data) use ($record): void {
                    $record->update([
                        'date' => $data['date'],
                        'notes' => $data['notes'] ?? null,
                    ]);
                    $this->record->refresh();

                    Notification::make()
                        ->title(__('Draft details updated'))
                        ->success()
                        ->send();
                }),

            // Izinkan unggah batch lanjutan (non-SN / SN) atau perbaikan file gagal langsung ke draft cabang yang sedang direview.
            TenantImporter::makeInitialImportGroup(lockedBranchId: (int) $record->branch_id)
                ->visible(fn (): bool => $isInitial && $record->status === 'draft' && StockOpnameResource::canEdit($record)),

            Action::make('continue_audit')
                ->label(fn (): string => $record->status === 'in_progress' ? __('Continue Counting') : __('Edit / Continue Audit'))
                ->icon('heroicon-o-pencil-square')
                ->color('warning')
                ->visible(fn (): bool => ! $isInitial && in_array($record->status, ['draft', 'in_progress'], true) && $hasOpname)
                ->url(fn (): string => $record->status === 'in_progress'
                    ? StockOpnameResource::getUrl('audit')
                    : StockOpnameResource::getUrl('audit', [
                        'token' => Crypt::encryptString($record->id.'|edit'),
                    ])
                ),

            Action::make('cancel')
                ->label($isInitial ? __('Cancel Draft') : __('Cancel Audit'))
                ->icon('heroicon-o-x-mark')
                ->color('danger')
                ->visible(fn (): bool => in_array($record->status, ['draft', 'in_progress'], true) && ($isInitial || $hasOpname))
                ->requiresConfirmation()
                ->modalHeading($isInitial ? __('Cancel Initial Stock Draft?') : __('Cancel Stock Audit?'))
                ->modalDescription($isInitial ? ModalDescriptions::initialStockCancel() : ModalDescriptions::stockAuditCancel())
                ->action(function () use ($record, $isInitial): void {
                    if ($isInitial) {
                        ActionStatus::initialStockCancel($record);
                        $this->redirect(StockResource::getUrl('index'));

                        return;
                    }

                    ActionStatus::stockAuditCancel($record);
                    $this->record->refresh();
                    $this->dispatch('stock-opname-status-updated');
                }),

            Action::make('back')
                ->label($isInitial ? __('Back to Stocks') : __('Back to Stock Opname'))
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->outlined()
                ->url(fn (): string => $isInitial
                    ? StockResource::getUrl('index')
                    : StockOpnameResource::getUrl('index')
                ),
        ];
    }

    /**
     * Gunakan Infolist ringan (menggantikan form Repeater berat) agar halaman Review tetap cepat
     * walau draft berisi ratusan SKU & ribuan serial, sementara daftar item dirender oleh StockOpnameItemsRelationManager.
     */
    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Draft — Not Posted Yet'))
                    ->icon('heroicon-o-exclamation-triangle')
                    ->iconColor('warning')
                    ->columnSpanFull()
                    ->visible(fn (StockOpname $record): bool => $record->status === 'draft')
                    ->schema([
                        TextEntry::make('draft_notice')
                            ->hiddenLabel()
                            ->state(fn (StockOpname $record): string => $record->type === 'initial'
                                ? __('Branch stock has NOT been updated yet. You can still add, edit, or delete items in the table below. Click "Post Initial Stock" at the top right once everything is verified.')
                                : __('Branch stock has NOT been updated yet. Check the discrepancy summary and item list below, then click "Post Audit" at the top right to apply stock adjustments.')
                            ),
                    ]),

                Section::make(__('Document Information'))
                    ->columnSpanFull()
                    ->columns(4)
                    ->schema([
                        TextEntry::make('reference')
                            ->label(__('Reference'))
                            ->copyable(),

                        TextEntry::make('type')
                            ->label(__('Type'))
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => $state === 'initial'
                                ? __('Initial Stock')
                                : __('Stock Opname (Audit)')
                            )
                            ->color(fn (string $state): string => $state === 'initial' ? 'info' : 'primary'),

                        TextEntry::make('branch.name')
                            ->label(__('Branch')),

                        TextEntry::make('status')
                            ->label(__('Status'))
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'posted' => 'success',
                                'in_progress' => 'warning',
                                'draft' => 'info',
                                'canceled' => 'danger',
                                default => 'gray',
                            }),

                        TextEntry::make('date')
                            ->label(__('Date'))
                            ->date(),

                        TextEntry::make('createdBy.name')
                            ->label(__('Created By'))
                            ->placeholder('-'),

                        TextEntry::make('postedBy.name')
                            ->label(__('Posted By'))
                            ->placeholder('-')
                            ->visible(fn (StockOpname $record): bool => $record->status === 'posted'),

                        TextEntry::make('posted_at')
                            ->label(__('Posted At'))
                            ->dateTime()
                            ->placeholder('-')
                            ->visible(fn (StockOpname $record): bool => $record->status === 'posted'),

                        TextEntry::make('cenceledBy.name')
                            ->label(__('Canceled By'))
                            ->placeholder('-')
                            ->visible(fn (StockOpname $record): bool => $record->status === 'canceled'),

                        TextEntry::make('cenceled_at')
                            ->label(__('Canceled At'))
                            ->dateTime()
                            ->placeholder('-')
                            ->visible(fn (StockOpname $record): bool => $record->status === 'canceled'),

                        TextEntry::make('notes')
                            ->label(__('Notes'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),

                Section::make(__('Summary'))
                    ->columnSpanFull()
                    ->columns(4)
                    ->schema([
                        TextEntry::make('summary_items')
                            ->label(fn (StockOpname $record): string => $record->type === 'initial'
                                ? __('Total Products / Variants')
                                : __('Items Counted')
                            )
                            ->state(fn (StockOpname $record): int => $record->items()->count()),

                        TextEntry::make('summary_total_qty')
                            ->label(__('Total Quantity'))
                            ->visible(fn (StockOpname $record): bool => $record->type === 'initial')
                            ->state(fn (StockOpname $record): int => (int) $record->items()->sum('actual_qty')),

                        TextEntry::make('summary_total_serials')
                            ->label(__('Total Serial Numbers'))
                            ->visible(fn (StockOpname $record): bool => $record->type === 'initial')
                            ->state(fn (StockOpname $record): int => StockOpnameItemSerial::whereHas(
                                'stockOpnameItem',
                                fn ($q) => $q->where('stock_opname_id', $record->id)
                            )->count()),

                        TextEntry::make('summary_discrepancy_items')
                            ->label(__('Items With Discrepancy'))
                            ->visible(fn (StockOpname $record): bool => $record->type === 'regular')
                            ->badge()
                            ->state(fn (StockOpname $record): int => $record->items()->where('difference', '!=', 0)->count())
                            ->color(fn (int $state): string => $state > 0 ? 'warning' : 'success'),

                        TextEntry::make('summary_discrepancy_qty')
                            ->label(__('Qty Adjustment (In / Out)'))
                            ->visible(fn (StockOpname $record): bool => $record->type === 'regular')
                            ->state(function (StockOpname $record): string {
                                $surplus = (int) $record->items()->where('difference', '>', 0)->sum('difference');
                                $shortage = abs((int) $record->items()->where('difference', '<', 0)->sum('difference'));

                                return "+{$surplus} / -{$shortage}";
                            }),

                        TextEntry::make('summary_serial_changes')
                            ->label(__('Serial Changes (LOST / EXTRA)'))
                            ->visible(fn (StockOpname $record): bool => $record->type === 'regular')
                            ->badge()
                            ->state(function (StockOpname $record): string {
                                $serialQuery = StockOpnameItemSerial::whereHas(
                                    'stockOpnameItem',
                                    fn ($q) => $q->where('stock_opname_id', $record->id)
                                );
                                $lost = (clone $serialQuery)->where('status', 'LOST')->count();
                                $extra = (clone $serialQuery)->where('status', 'EXTRA')->count();

                                return "LOST: {$lost} · EXTRA: {$extra}";
                            })
                            ->color(function (StockOpname $record): string {
                                $hasChanges = StockOpnameItemSerial::whereHas(
                                    'stockOpnameItem',
                                    fn ($q) => $q->where('stock_opname_id', $record->id)
                                )->whereIn('status', ['LOST', 'EXTRA'])->exists();

                                return $hasChanges ? 'warning' : 'success';
                            }),
                    ]),
            ]);
    }
}
