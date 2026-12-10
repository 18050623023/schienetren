<?php

namespace App\Filament\Tenant\Resources\Stocks\Tables;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\StockOpnames\StockOpnameResource;
use App\Filament\Tenant\Resources\Stocks\Actions\AdjustStockAction;
use App\Models\Tenant\StockOpname;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StocksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(null)
            ->recordAction(fn ($record) => $record->product->has_sn ? 'viewSerials' : null)
            ->reorderable()
            ->query(
                $table->getQuery()
                    ->when(session('current_branch_id'),
                        fn ($q, $branchId) => $q->where('branch_id', $branchId)
                    )
            )
            ->contentGrid([
                'md' => 3,
                'xl' => 4,
            ])
            ->columns([
                Stack::make([
                    TextColumn::make('product.code')
                        ->searchable()
                        ->state(fn ($record) =>
                            // dd($record)
                            $record->product->code
                        ),
                    TextColumn::make('branch.name')
                        ->searchable()
                        ->visible(fn ($record) => $record?->branch_id != session('current_branch_id')),
                    TextColumn::make('product.name')
                        ->searchable()
                        ->state(fn ($record) => implode(' ', array_filter([
                            $record->product?->brand?->name,
                            $record->product?->name,
                            $record->productVariant?->name,
                        ]))),
                    // TextColumn::make('productVariant.name'),
                    TextColumn::make('stock')
                        ->state(fn ($record) => trim(__('Stock: :stock :unit', [
                            'stock' => $record->stock,
                            'unit' => $record->product?->unit?->name ?? '',
                        ]))),
                ]),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                AdjustStockAction::make(),

                ViewAction::make('viewSerials')
                    ->label(__('View Serials'))
                    ->mountUsing(function ($record) {
                        // Cek ketersediaan serial khusus untuk cabang record ini (bukan lintas semua cabang).
                        $isBranchSerialEmpty = ! $record->productVariant
                            ?->productSerial()
                            ->where('branch_id', $record->branch_id)
                            ->exists();

                        if ($record->product->has_sn && $isBranchSerialEmpty) {
                            // Tampilkan tombol shortcut Audit hanya jika fitur STOCK_OPNAME aktif agar tidak 403.
                            $hasOpname = (bool) tenant()?->hasFeatureCode(TenantFeature::STOCK_OPNAME);

                            $notification = Notification::make()
                                ->title(__('Serials Empty'))
                                ->body($hasOpname
                                    ? __('No serial numbers found for this branch. Please enter serial numbers in Stock Opname (Audit) or via Adjust Stock.')
                                    : __('No serial numbers found for this branch. Please add serial numbers via Adjust Stock.')
                                )
                                ->danger();

                            if ($hasOpname) {
                                $notification->actions([
                                    Action::make('audit')
                                        ->label(__('Audit'))
                                        ->url(route('filament.tenant.resources.stock-opnames.audit'))
                                        ->button(),
                                ]);
                            }

                            $notification->send();
                        }
                    })

                    ->modalHeading(fn ($record) => ! $record->productVariant
                        ?->productSerial()
                        ->where('branch_id', $record->branch_id)
                        ->exists()
                            ? __('⚠️ Product Serial Numbers (Empty)')
                            : __('Product Serial Numbers')
                    )

                    ->modalWidth('4xl')
                    ->visible(fn ($record) => $record->product->has_sn == true)
                    ->infolist([
                    Section::make(__('Product Info'))
                        ->columns(3)
                        ->schema([
                            // dd($record),
                            TextEntry::make('product.code')
                                ->label('Product Code'),
                            TextEntry::make('product.name')
                                ->label('Product')
                                ->state(fn ($record) => implode(' ', array_filter([
                                    $record->product?->brand?->name,
                                    $record->product?->name,
                                    $record->productVariant?->name,
                                ]))),
                            TextEntry::make('branch.name')
                                ->label('Branch'),
                            // TextEntry::make('product.has_sn')
                            //     ->label('Has SN')
                            //     ->badge()
                            //     // ->visible(fn ($record) => dd($record))
                            //     ->color(fn ($state) => $state ? 'success' : 'gray'),
                        ]),

                    ViewEntry::make('serials')
                        ->view('filament.tenant.components.serial-modal')
                        ->visible(fn ($record) => $record->product->has_sn),
                    // Section::make('Serial Numbers')
                    //     ->visible(fn ($record) => $record->product->has_sn)
                    //     ->schema([
                    //         // Repeater::make('productVariant.productSerials')
                    //         //     ->relationship()
                    //         //     ->schema([
                    //         //         TextEntry::make('serial_number'),
                    //         //     ])
                    //         //     ->columns(2),

                    //         TextEntry::make('serials')
                    //             ->label('Serial Numbers')
                    //             ->state(fn ($record) =>
                    //                 // dd($record->productVariant->productSerial),
                    //                 $record->productVariant
                    //                     ->productSerial
                    //                     ->map(fn ($serial) =>
                    //                         "{$serial->serial_number} ({$serial->status})"
                    //                     )
                    //                     ->toArray()
                    //             )
                    //             ->listWithLineBreaks()
                    //         // TextEntry::make('productVariant.productSerials.serial_number')
                    //         //     ->listWithLineBreaks()
                    //         //     ->label('Serial Numbers'),
                    //     ]),
                    ]),
            ])
            ->emptyStateHeading(function (): string {
                $branchId = session('current_branch_id');
                $activeDraft = StockOpname::query()
                    ->when($branchId, fn ($q, $id) => $q->where('branch_id', $id))
                    ->where('type', 'initial')
                    ->where('status', 'draft')
                    ->first();

                if ($activeDraft) {
                    return __('Initial Stock Draft Awaiting Posting');
                }

                return __('No Stock Recorded Yet');
            })
            ->emptyStateDescription(function (): string {
                $branchId = session('current_branch_id');
                $activeDraft = StockOpname::query()
                    ->when($branchId, fn ($q, $id) => $q->where('branch_id', $id))
                    ->where('type', 'initial')
                    ->where('status', 'draft')
                    ->first();

                if ($activeDraft) {
                    return __('Review and post draft :ref to activate opening stock for this branch.', [
                        'ref' => $activeDraft->reference,
                    ]);
                }

                return tenant()?->hasFeatureCode(TenantFeature::DATA_IMPORT)
                    ? __('Start by setting up Initial Stock manually or importing from CSV/XLSX.')
                    : __('Start by setting up Initial Stock manually.');
            })
            ->emptyStateActions([
                // Empty-state CTA selaras dengan izin/policy agar tidak menampilkan tombol 403.
                Action::make('empty_review_draft')
                    ->label(__('Review & Post Draft'))
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color('warning')
                    ->visible(function (): bool {
                        $branchId = session('current_branch_id');
                        $draft = StockOpname::query()
                            ->when($branchId, fn ($q, $id) => $q->where('branch_id', $id))
                            ->where('type', 'initial')
                            ->where('status', 'draft')
                            ->latest('id')
                            ->first();

                        return $draft !== null && StockOpnameResource::canView($draft);
                    })
                    ->url(function (): string {
                        $branchId = session('current_branch_id');
                        $draft = StockOpname::query()
                            ->when($branchId, fn ($q, $id) => $q->where('branch_id', $id))
                            ->where('type', 'initial')
                            ->where('status', 'draft')
                            ->latest('id')
                            ->first();

                        return $draft
                            ? StockOpnameResource::getUrl('view', ['record' => $draft])
                            : StockOpnameResource::getUrl('index', ['tab' => 'initial']);
                    }),
                Action::make('empty_setup_initial')
                    ->label(__('Setup Initial Stock'))
                    ->icon('heroicon-o-plus-circle')
                    ->color('primary')
                    ->visible(fn (): bool => StockOpnameResource::canCreate())
                    ->url(fn (): string => StockOpnameResource::getUrl('create')),
            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                //     DeleteBulkAction::make(),
                // ]),
            ]);
    }
}
