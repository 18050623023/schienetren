<?php

namespace App\Filament\Tenant\Resources\StockOpnames\RelationManagers;

use App\Filament\Tenant\Resources\StockOpnames\StockOpnameResource;
use App\Models\Tenant\Product;
use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\ProductVariant;
use App\Models\Tenant\StockOpname;
use App\Models\Tenant\StockOpnameItem;
use App\Models\Tenant\StockOpnameItemSerial;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Exceptions\Halt;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;

class StockOpnameItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    // Segarkan ownerRecord segera saat status dokumen berubah (posted/canceled) dari halaman Review agar tabel langsung read-only.
    #[On('stock-opname-status-updated')]
    public function refreshOwnerStatus(): void
    {
        $this->ownerRecord->refresh();
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return $ownerRecord instanceof StockOpname && $ownerRecord->type === 'initial'
            ? __('Initial Stock Items')
            : __('Audited Items');
    }

    /**
     * Aturan edit item pada halaman Review (Opsi A — siap ratusan/ribuan baris hasil Importer):
     * hanya aktif saat dokumen adalah Draft Initial Stock dan user memiliki izin update.
     * Dokumen Audit (regular) maupun dokumen posted/canceled selalu read-only di tabel ini.
     */
    public function isReadOnly(): bool
    {
        $owner = $this->getOwnerRecord();

        return ! (
            $owner instanceof StockOpname
            && $owner->type === 'initial'
            && $owner->status === 'draft'
            && StockOpnameResource::canEdit($owner)
        );
    }

    public function table(Table $table): Table
    {
        /** @var StockOpname $owner */
        $owner = $this->getOwnerRecord();
        $isInitial = $owner->type === 'initial';

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['product.brand', 'productVariant', 'serials']))
            ->paginated([10, 25, 50])
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('product.name')
                    ->label(__('Product'))
                    ->state(fn (StockOpnameItem $record): string => trim(implode(' ', array_filter([
                        $record->product?->brand?->name,
                        $record->product?->name,
                    ]))))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search) {
                            $q->whereHas('product', fn (Builder $p) => $p->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                                ->orWhereHas('productVariant', fn (Builder $v) => $v->where('sku', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
                        });
                    }),

                TextColumn::make('productVariant.sku')
                    ->label(__('Variant / SKU'))
                    ->state(function (StockOpnameItem $record): string {
                        $name = $record->productVariant?->name;
                        $sku = $record->productVariant?->sku;

                        return $name && $sku && $name !== $sku
                            ? "{$name} ({$sku})"
                            : ($sku ?? $name ?? '-');
                    }),

                TextColumn::make('system_qty')
                    ->label(__('System Qty'))
                    ->numeric()
                    ->visible(! $isInitial),

                TextColumn::make('actual_qty')
                    ->label($isInitial ? __('Quantity') : __('Actual Qty'))
                    ->numeric()
                    ->sortable(),

                TextColumn::make('difference')
                    ->label(__('Difference'))
                    ->badge()
                    ->visible(! $isInitial)
                    ->formatStateUsing(fn ($state): string => ((int) $state > 0 ? '+' : '').(int) $state)
                    ->color(fn ($state): string => match (true) {
                        (int) $state > 0 => 'success',
                        (int) $state < 0 => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('serials_summary')
                    ->label(__('Serial Numbers'))
                    ->badge()
                    ->state(function (StockOpnameItem $record) use ($isInitial): string {
                        if (! $record->product?->has_sn) {
                            return '-';
                        }

                        if ($isInitial) {
                            return __(':count SN', ['count' => $record->serials->count()]);
                        }

                        $ok = $record->serials->where('status', 'OK')->count();
                        $lost = $record->serials->where('status', 'LOST')->count();
                        $extra = $record->serials->where('status', 'EXTRA')->count();

                        return "OK: {$ok} · LOST: {$lost} · EXTRA: {$extra}";
                    })
                    ->color(function (StockOpnameItem $record) use ($isInitial): string {
                        if (! $record->product?->has_sn) {
                            return 'gray';
                        }

                        if ($isInitial) {
                            return $record->serials->count() === (int) $record->actual_qty ? 'info' : 'warning';
                        }

                        if ($record->serials->where('status', 'LOST')->isNotEmpty()) {
                            return 'danger';
                        }

                        if ($record->serials->where('status', 'EXTRA')->isNotEmpty()) {
                            return 'warning';
                        }

                        return 'success';
                    }),

                TextColumn::make('note')
                    ->label(__('Notes'))
                    ->limit(40)
                    ->placeholder('-'),
            ])
            ->filters([
                // Filter khusus Audit agar pemilik usaha langsung bisa fokus meninjau item yang berselisih sebelum posting.
                Filter::make('only_discrepancies')
                    ->label(__('Only Discrepancies'))
                    ->visible(! $isInitial)
                    ->query(fn (Builder $query): Builder => $query->where('difference', '!=', 0)),
            ])
            ->headerActions([
                Action::make('add_item')
                    ->label(__('Add Item'))
                    ->icon('heroicon-o-plus')
                    ->color('primary')
                    ->visible(fn (): bool => ! $this->isReadOnly())
                    ->modalHeading(__('Add Initial Stock Item'))
                    ->modalWidth('lg')
                    ->schema([
                        // Gunakan pencarian lazy (tanpa Product::all()) agar ringan pada katalog produk besar.
                        Select::make('product_id')
                            ->label(__('Product'))
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => Product::query()
                                ->where('type', 'product')
                                ->where(fn (Builder $q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                                ->limit(30)
                                ->pluck('name', 'id')
                                ->toArray()
                            )
                            ->getOptionLabelUsing(fn ($value): ?string => Product::find($value)?->name)
                            ->options(fn (): array => Product::query()
                                ->where('type', 'product')
                                ->orderBy('name')
                                ->limit(30)
                                ->pluck('name', 'id')
                                ->toArray()
                            )
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set): void {
                                if (! $state) {
                                    $set('product_variant_id', null);

                                    return;
                                }

                                $product = Product::find($state);
                                if ($product && ! $product->has_variant) {
                                    $set('product_variant_id', ProductVariant::where('product_id', $product->id)->value('id'));
                                } else {
                                    $set('product_variant_id', null);
                                }
                            })
                            ->required(),

                        Select::make('product_variant_id')
                            ->label(__('Product Variant / SKU'))
                            ->options(function (callable $get) use ($owner): array {
                                $productId = $get('product_id');
                                if (! $productId) {
                                    return [];
                                }

                                $usedVariantIds = $owner->items()->pluck('product_variant_id')->filter()->all();

                                return ProductVariant::query()
                                    ->where('product_id', $productId)
                                    ->whereNotIn('id', $usedVariantIds)
                                    ->get()
                                    ->mapWithKeys(fn (ProductVariant $v): array => [
                                        $v->id => $v->name && $v->name !== $v->sku ? "{$v->name} ({$v->sku})" : ($v->sku ?? $v->name),
                                    ])
                                    ->toArray();
                            })
                            ->disabled(fn (callable $get): bool => filled($get('product_id'))
                                && Product::find($get('product_id'))?->has_variant == 0
                                && filled($get('product_variant_id'))
                            )
                            ->dehydrated()
                            ->searchable()
                            ->required(),

                        TextInput::make('actual_qty')
                            ->label(__('Quantity'))
                            ->numeric()
                            ->minValue(1)
                            ->default(1)
                            ->live()
                            ->required(),

                        Textarea::make('serial_numbers_text')
                            ->label(__('Serial Numbers (one per line)'))
                            ->rows(5)
                            ->placeholder("SN-001\nSN-002\nSN-003")
                            ->visible(fn (callable $get): bool => filled($get('product_id')) && (bool) Product::find($get('product_id'))?->has_sn)
                            ->required(fn (callable $get): bool => filled($get('product_id')) && (bool) Product::find($get('product_id'))?->has_sn)
                            ->helperText(fn (callable $get): string => __('Enter exactly :qty unique serial number(s), separated by new lines or commas.', [
                                'qty' => max(1, (int) ($get('actual_qty') ?: 1)),
                            ])),

                        Textarea::make('note')
                            ->label(__('Notes'))
                            ->rows(2),
                    ])
                    ->action(function (array $data) use ($owner): void {
                        $this->createDraftItem($owner, $data);
                    }),
            ])
            ->recordActions([
                Action::make('view_serials')
                    ->label(__('Serials'))
                    ->icon('heroicon-o-list-bullet')
                    ->color('gray')
                    ->visible(fn (StockOpnameItem $record): bool => (bool) $record->product?->has_sn && $record->serials->isNotEmpty())
                    ->modalHeading(fn (StockOpnameItem $record): string => __('Serial Numbers — :product', [
                        'product' => trim(implode(' ', array_filter([$record->product?->brand?->name, $record->product?->name]))),
                    ]))
                    ->modalContent(fn (StockOpnameItem $record) => view('filament.tenant.components.stock-opname-serial-modal', ['itemId' => $record->id]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Close')),

                Action::make('edit_item')
                    ->label(__('Edit'))
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->visible(fn (): bool => ! $this->isReadOnly())
                    ->modalHeading(__('Edit Initial Stock Item'))
                    ->modalWidth('lg')
                    ->fillForm(fn (StockOpnameItem $record): array => [
                        'actual_qty' => (int) $record->actual_qty,
                        'serial_numbers_text' => $record->serials->pluck('serial_number')->implode("\n"),
                        'note' => $record->note,
                    ])
                    ->schema(fn (StockOpnameItem $record): array => [
                        TextEntry::make('product_info')
                            ->label(__('Product / Variant'))
                            ->state(trim(implode(' ', array_filter([
                                $record->product?->brand?->name,
                                $record->product?->name,
                                $record->productVariant?->sku ? "({$record->productVariant->sku})" : null,
                            ])))),

                        TextInput::make('actual_qty')
                            ->label(__('Quantity'))
                            ->numeric()
                            ->minValue(1)
                            ->live()
                            ->required(),

                        Textarea::make('serial_numbers_text')
                            ->label(__('Serial Numbers (one per line)'))
                            ->rows(5)
                            ->visible((bool) $record->product?->has_sn)
                            ->required((bool) $record->product?->has_sn)
                            ->helperText(fn (callable $get): string => __('Enter exactly :qty unique serial number(s), separated by new lines or commas.', [
                                'qty' => max(1, (int) ($get('actual_qty') ?: 1)),
                            ])),

                        Textarea::make('note')
                            ->label(__('Notes'))
                            ->rows(2),
                    ])
                    ->action(function (StockOpnameItem $record, array $data) use ($owner): void {
                        $this->updateDraftItem($owner, $record, $data);
                    }),

                Action::make('delete_item')
                    ->label(__('Delete'))
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->visible(fn (): bool => ! $this->isReadOnly())
                    ->requiresConfirmation()
                    ->modalHeading(__('Remove Item from Draft?'))
                    ->modalDescription(__('This item and its draft serial numbers will be removed from the Initial Stock draft.'))
                    ->action(function (StockOpnameItem $record): void {
                        if ($this->isReadOnly()) {
                            abort(403, __('This Stock Opname can no longer be modified.'));
                        }

                        DB::transaction(function () use ($record): void {
                            $record->serials()->delete();
                            $record->delete();
                        });

                        $this->dispatch('stock-opname-items-updated');

                        Notification::make()
                            ->title(__('Item removed from draft'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    /**
     * Parse input serial number (dipisahkan baris baru atau koma) menjadi daftar unik yang bersih.
     *
     * @return list<string>
     */
    public static function parseSerialNumbers(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $parts = preg_split('/[\r\n,]+/', $raw) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $sn): bool => $sn !== ''));
    }

    /**
     * Tambah item baru (beserta serial jika has_sn) ke Draft Initial Stock dengan validasi lengkap.
     */
    protected function createDraftItem(StockOpname $owner, array $data): void
    {
        if ($this->isReadOnly()) {
            abort(403, __('This Stock Opname can no longer be modified.'));
        }

        $product = Product::findOrFail($data['product_id']);
        $variantId = (int) $data['product_variant_id'];
        $qty = (int) $data['actual_qty'];

        if ($owner->items()->where('product_variant_id', $variantId)->exists()) {
            $this->failDraftAction(__('This variant is already listed in this draft. Please edit the existing row instead.'));
        }

        $serials = $product->has_sn
            ? $this->validateDraftSerials($owner, $variantId, $qty, $data['serial_numbers_text'] ?? null)
            : [];

        DB::transaction(function () use ($owner, $product, $variantId, $qty, $serials, $data): void {
            $item = StockOpnameItem::create([
                'stock_opname_id' => $owner->id,
                'branch_id' => $owner->branch_id,
                'product_id' => $product->id,
                'product_variant_id' => $variantId,
                'system_qty' => $qty,
                'actual_qty' => $qty,
                'note' => $data['note'] ?? null,
            ]);

            foreach ($serials as $sn) {
                StockOpnameItemSerial::create([
                    'stock_opname_item_id' => $item->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $variantId,
                    'serial_number' => $sn,
                    'status' => 'EXTRA',
                ]);
            }
        });

        $this->dispatch('stock-opname-items-updated');

        Notification::make()
            ->title(__('Item added to draft'))
            ->success()
            ->send();
    }

    /**
     * Perbarui kuantitas, catatan, dan daftar serial sebuah item pada Draft Initial Stock.
     */
    protected function updateDraftItem(StockOpname $owner, StockOpnameItem $record, array $data): void
    {
        if ($this->isReadOnly()) {
            abort(403, __('This Stock Opname can no longer be modified.'));
        }

        $qty = (int) $data['actual_qty'];
        $hasSn = (bool) $record->product?->has_sn;

        $serials = $hasSn
            ? $this->validateDraftSerials($owner, (int) $record->product_variant_id, $qty, $data['serial_numbers_text'] ?? null, $record->id)
            : [];

        DB::transaction(function () use ($record, $qty, $hasSn, $serials, $data): void {
            $record->update([
                'actual_qty' => $qty,
                'difference' => $qty - (int) $record->system_qty,
                'note' => $data['note'] ?? null,
            ]);

            if ($hasSn) {
                $record->serials()->delete();

                foreach ($serials as $sn) {
                    StockOpnameItemSerial::create([
                        'stock_opname_item_id' => $record->id,
                        'product_id' => $record->product_id,
                        'product_variant_id' => $record->product_variant_id,
                        'serial_number' => $sn,
                        'status' => 'EXTRA',
                    ]);
                }
            }
        });

        $this->dispatch('stock-opname-items-updated');

        Notification::make()
            ->title(__('Draft item updated'))
            ->success()
            ->send();
    }

    /**
     * Validasi daftar serial untuk item Draft Initial Stock:
     * jumlah harus sama dengan qty, bebas duplikat internal/draft, dan tidak sedang available di cabang lain.
     *
     * @return list<string>
     */
    protected function validateDraftSerials(
        StockOpname $owner,
        int $variantId,
        int $qty,
        ?string $rawSerials,
        ?int $ignoreItemId = null
    ): array {
        $serials = self::parseSerialNumbers($rawSerials);

        if (count($serials) !== $qty) {
            $this->failDraftAction(__('Serial number count (:entered) must match quantity (:qty).', [
                'entered' => count($serials),
                'qty' => $qty,
            ]));
        }

        if (count(array_unique($serials)) !== count($serials)) {
            $this->failDraftAction(__('Duplicate serial numbers were entered. Each serial number must be unique.'));
        }

        $duplicateInDraft = StockOpnameItemSerial::query()
            ->whereHas('stockOpnameItem', fn (Builder $q) => $q
                ->where('stock_opname_id', $owner->id)
                ->when($ignoreItemId, fn (Builder $q2, int $id) => $q2->where('id', '!=', $id))
            )
            ->whereIn('serial_number', $serials)
            ->value('serial_number');

        if ($duplicateInDraft) {
            $this->failDraftAction(__("Serial number ':sn' is already entered in another item of this draft.", [
                'sn' => $duplicateInDraft,
            ]));
        }

        $otherBranchSerial = ProductSerial::with('branch')
            ->where('product_variant_id', $variantId)
            ->where('branch_id', '!=', $owner->branch_id)
            ->where('status', 'available')
            ->whereIn('serial_number', $serials)
            ->first();

        if ($otherBranchSerial) {
            $this->failDraftAction(__("Serial number ':sn' is currently available in branch ':branch'. Please use Stock Transfer instead.", [
                'sn' => $otherBranchSerial->serial_number,
                'branch' => $otherBranchSerial->branch?->name ?? '#'.$otherBranchSerial->branch_id,
            ]));
        }

        return $serials;
    }

    protected function failDraftAction(string $message): never
    {
        Notification::make()
            ->title(__('Validation Failed'))
            ->body($message)
            ->danger()
            ->send();

        throw new Halt;
    }
}
