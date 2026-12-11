<?php

namespace App\Filament\Tenant\Resources\Repairs\RepairWarrantyClaims\Schemas;

use App\Enums\RepairDeviceStatus;
use App\Enums\RepairStatus;
use App\Filament\Tenant\Pages\TechnicianBoard;
use App\Filament\Tenant\Resources\Repairs\RepairResource;
use App\Models\Tenant\Branch;
use App\Models\Tenant\PaymentMethod;
use App\Models\Tenant\Repair;
use App\Models\Tenant\RepairDevice;
use App\Models\Tenant\RepairInvoice;
use App\Models\Tenant\RepairPayment;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockMovement;
use App\Models\Tenant\User;
use App\Services\RepairService;
use App\Services\Stock\StockAdjustmentService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RepairWarrantyClaimForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Warranty Claim Details'))
                    ->schema([
                        TextEntry::make('item_name')
                            ->label('Claimed Item / Service')
                            ->state(function ($record) {
                                if (! $record) {
                                    return '-';
                                }
                                $productName = $record->repairItemWarranty->repairItem->productVariant->product->name ?? '';
                                $variantName = $record->repairItemWarranty->repairItem->productVariant->name ?? '';

                                return trim($productName.' '.$variantName);
                            }),
                        TextEntry::make('repair_code')
                            ->label('Original Repair Code')
                            ->state(fn ($record) => $record?->repairItemWarranty?->repairItem?->repairDevice?->repair?->code ?? '-'),
                        TextEntry::make('warranty_period')
                            ->label('Warranty Period')
                            ->state(function ($record) {
                                if (! $record) {
                                    return '-';
                                }
                                $start = $record->repairItemWarranty->start_date;
                                $end = $record->repairItemWarranty->end_date;

                                return __(':start to :end', ['start' => $start, 'end' => $end]);
                            }),
                    ])->columns(3),

                Section::make(__('Issue Information'))
                    ->schema([
                        DatePicker::make('claim_date')
                            ->label('Claim Date')
                            ->required()
                            ->disabled(),
                        Textarea::make('problems')
                            ->label('Complaint / Issue')
                            ->required()
                            ->columnSpanFull()
                            ->disabled(),
                    ]),

                Section::make(__('Handling'))
                    ->columnSpanFull()
                    // ->headerActions([

                    // ])
                    ->schema([
                        Select::make('status')
                            ->label('Claim Status')
                            ->options([
                                'pending' => __('Pending'),
                                'in_progress' => __('In Progress'),
                                'completed' => __('Completed / Approved'),
                                'rejected' => __('Rejected'),
                            ])
                            ->disabled(fn () => Auth::user()->hasRole(settingTenant('tenant_technical_roles', ['technician'])))
                            ->dehydrated()
                            ->required(),
                        Select::make('handled_by')
                            ->label('Handled By')
                            ->relationship('handledBy', 'name')
                            ->default(Auth::id())
                            ->disabled(fn () => Auth::user()->hasRole(settingTenant('tenant_technical_roles', ['technician'])))
                            ->dehydrated()
                            ->required(),

                        Actions::make([
                            Action::make('create_rma')
                                ->label(__('Create Repair'))
                                ->icon('heroicon-o-document-plus')
                                ->color('warning')
                                ->requiresConfirmation()
                                ->modalHeading(__('Create New Repair'))
                                ->modalDescription(__('Are you sure you want to create a new Repair ticket for this warranty claim? Customer and device data will be copied.'))
                                ->schema(fn () => Auth::user()->hasRole(settingTenant('tenant_technical_roles', ['technician'])) ? [
                                    Radio::make('assignment')
                                        ->label('Technician Assignment')
                                        ->inline()
                                        ->options([
                                            'todo' => __('General Queue (To Do)'),
                                            'checking' => __('Assign to Me Directly (Checking)'),
                                        ])
                                        ->default('todo')
                                        ->required(),
                                ] : [])
                                ->visible(fn ($record) => $record !== null && empty($record->new_repair_id))
                                ->action(function ($record, array $data, Get $get) {
                                    if (! $record) {
                                        return;
                                    }

                                    $originalRepairDevice = $record->repairItemWarranty?->repairItem?->repairDevice;
                                    if (! $originalRepairDevice || ! $originalRepairDevice->repair) {
                                        Notification::make()
                                            ->title(__('Failed'))
                                            ->body(__('Original device data not found.'))
                                            ->danger()
                                            ->send();

                                        return;
                                    }

                                    $originalRepair = $originalRepairDevice->repair;
                                    $branchId = $originalRepair->branch_id ?? session('current_branch_id');
                                    $branch = Branch::find($branchId);

                                    if (! $branch) {
                                        Notification::make()
                                            ->title(__('Failed'))
                                            ->body(__('Branch data not found.'))
                                            ->danger()
                                            ->send();

                                        return;
                                    }

                                    $isTechnician = Auth::user()->hasRole(settingTenant('tenant_technical_roles', ['technician']));
                                    $handledByUserId = null;
                                    $activeAssignment = null;

                                    if ($isTechnician) {
                                        $assignment = $data['assignment'] ?? 'todo';
                                        if ($assignment === 'checking') {
                                            $handledByUserId = Auth::id();
                                        }
                                    } else {
                                        $handledByUserId = $get('handled_by');
                                    }

                                    if ($handledByUserId) {
                                        $handledUser = User::find($handledByUserId);
                                        if ($handledUser && $handledUser->employees) {
                                            $activeAssignment = $handledUser->employees->assignments()
                                                ->where(function ($q) {
                                                    $q->whereNull('end_date')
                                                        ->orWhereDate('end_date', '>=', now());
                                                })
                                                ->latest()
                                                ->first();
                                        }

                                        if (! $activeAssignment) {
                                            Notification::make()
                                                ->title(__('Failed'))
                                                ->body(__('The selected technician is no longer active or does not have a valid branch assignment.'))
                                                ->danger()
                                                ->send();

                                            return;
                                        }
                                    }

                                    $newRepairId = DB::transaction(function () use ($record, $originalRepair, $originalRepairDevice, $branch, $activeAssignment) {
                                        $repairService = new RepairService;
                                        $codeData = $repairService->generateRepairCode($branch, true);

                                        $newRepair = Repair::create([
                                            'branch_id' => $branch->id,
                                            'client_id' => $originalRepair->client_id,
                                            'code' => $codeData['code'],
                                            'sequence' => $codeData['sequence'],
                                            'status' => RepairStatus::Incoming,
                                            'created_by' => Auth::id(),
                                            'received_by' => Auth::user()->hasRole(settingTenant('tenant_technical_roles', ['technician'])) ? null : Auth::id(),
                                        ]);

                                        $newDevice = RepairDevice::create([
                                            'repair_id' => $newRepair->id,
                                            'device_type_id' => $originalRepairDevice->device_type_id,
                                            'brand_id' => $originalRepairDevice->brand_id,
                                            'model' => $originalRepairDevice->model,
                                            'color' => $originalRepairDevice->color,
                                            'serial_number' => $originalRepairDevice->serial_number,
                                            'imei' => $originalRepairDevice->imei,
                                            'problems' => __('Warranty Claim: :problems', ['problems' => $record->problems]),
                                            'accessories' => $originalRepairDevice->accessories,
                                            'checklist' => $originalRepairDevice->checklist,
                                            'status' => RepairDeviceStatus::Todo,
                                        ]);

                                        if ($activeAssignment) {
                                            $newDevice->technicians()->create([
                                                'employee_assignment_id' => $activeAssignment->id,
                                                'role' => 'primary',
                                            ]);

                                            // Update status to Checking AFTER assigning technician manually
                                            $newDevice->update(['status' => RepairDeviceStatus::Checking]);
                                        }

                                        $record->update([
                                            'new_repair_id' => $newRepair->id,
                                            'status' => 'in_progress',
                                        ]);

                                        return $newRepair->id;
                                    });

                                    Notification::make()
                                        ->title(__('Success'))
                                        ->body(__('A new repair ticket has been created.'))
                                        ->success()
                                        ->send();

                                    if ($isTechnician) {
                                        redirect()->to(TechnicianBoard::getUrl());
                                    } else {
                                        redirect()->to(RepairResource::getUrl('index').'?tableAction=edit&tableActionRecord='.$newRepairId);
                                    }
                                }),
                            Action::make('process_refund')
                                ->label(__('Return & Refund'))
                                ->icon('heroicon-o-arrow-uturn-left')
                                ->color('danger')
                                ->modalHeading(__('Process Spare Part Return & Customer Refund'))
                                ->modalDescription(__('This process will refund the customer (recorded as a cash expense), void the warranty period (VOID), and adjust spare part stock.'))
                                ->modalSubmitActionLabel(__('Confirm Return & Refund'))
                                ->visible(fn ($record) => $record !== null && $record->status !== 'completed' && $record->status !== 'rejected' && empty($record->refund_payment_id))
                                ->schema(function ($record) {
                                    $item = $record?->repairItemWarranty?->repairItem;
                                    $origPrice = $item?->subtotal_item ?? $item?->price ?? 0;
                                    $productName = $item?->productVariant?->product?->name ?? '';
                                    $variantName = $item?->productVariant?->name ?? '';
                                    $fullItemName = trim($productName.' '.$variantName) ?: __('Spare Part / Service');

                                    return [
                                        TextEntry::make('info_item')
                                            ->label('Returned Item')
                                            ->state(__(':item (Original Price: Rp :price)', ['item' => $fullItemName, 'price' => number_format($origPrice, 0, ',', '.')])),
                                        TextInput::make('refund_amount')
                                            ->label('Refund Amount')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->default($origPrice)
                                            ->required()
                                            ->helperText(__('Actual cash amount refunded to the customer. Can be adjusted if there is an admin/inspection fee deduction.'))
                                            ->minValue(0),
                                        Select::make('payment_method_id')
                                            ->label('Outgoing Payment Method')
                                            ->options(PaymentMethod::pluck('name', 'id'))
                                            ->required()
                                            ->searchable()
                                            ->preload()
                                            ->helperText(__('Select the account/cash register used to disburse the refund.')),
                                        Select::make('return_item_action')
                                            ->label('Returned Spare Part Handling')
                                            ->options([
                                                'damaged' => __('Damaged / Defective Item (Kept for supplier return / vendor claim)'),
                                                'restock' => __('Return to Sellable Warehouse Stock (Restock +1)'),
                                                'scrap' => __('Discarded / Waste Item (Scrap)'),
                                            ])
                                            ->default('damaged')
                                            ->required(),
                                        Textarea::make('refund_reason')
                                            ->label('Return & Refund Reason')
                                            ->required()
                                            ->default(fn (): string => __('Customer requested a refund due to a defective spare part.'))
                                            ->rows(2),
                                    ];
                                })
                                ->action(function ($record, array $data) {
                                    if (! $record) {
                                        return;
                                    }

                                    DB::transaction(function () use ($record, $data) {
                                        $warranty = $record->repairItemWarranty;
                                        $repairItem = $warranty?->repairItem;
                                        $repairDevice = $repairItem?->repairDevice;
                                        $repair = $repairDevice?->repair;

                                        if (! $repair) {
                                            throw new \Exception(__('Original repair data not found.'));
                                        }

                                        $invoice = RepairInvoice::findOrCreateForRepair($repair);

                                        // 1. Simpan pembayaran bertipe 'refund'
                                        $payment = RepairPayment::create([
                                            'repair_invoice_id' => $invoice->id,
                                            'type' => 'refund',
                                            'payment_method_id' => $data['payment_method_id'],
                                            'reference_number' => 'REF-'.strtoupper(Str::random(6)),
                                            'amount' => (int) $data['refund_amount'],
                                            'refund_reason' => $data['refund_reason'],
                                            'payment_date' => now(),
                                            'created_by' => Auth::id(),
                                        ]);

                                        // 2. Perlakuan fisik sparepart
                                        if ($repairItem && $repairItem->product_variant_id) {
                                            $branchId = $repair->branch_id ?? session('current_branch_id');
                                            $variant = $repairItem->productVariant;
                                            $serials = $repairItem->stockMovement?->productSerials ?? collect();

                                            if ($data['return_item_action'] === 'restock' && $variant) {
                                                $quantity = $repairItem->qty ?? 1;

                                                if ($variant->product?->has_sn && $serials->isNotEmpty()) {
                                                    // Delegasikan ke StockAdjustmentService agar saldo stok, StockMovement,
                                                    // reaktivasi ProductSerial ('used' -> 'available'), dan pivot stock_movement_serials konsisten.
                                                    app(StockAdjustmentService::class)->adjust(
                                                        branchId: (int) $branchId,
                                                        productId: (int) $variant->product_id,
                                                        variantId: (int) $variant->id,
                                                        direction: 'in',
                                                        quantity: $serials->count(),
                                                        reason: __('Restock returned item from warranty claim #:id', ['id' => $record->id]),
                                                        newSerialNumbers: $serials->pluck('serial_number')->all(),
                                                        sourceType: get_class($record),
                                                        sourceId: $record->id,
                                                        notePrefix: '',
                                                        allowUsedReactivation: true,
                                                        targetInStatus: 'available',
                                                    );
                                                } else {
                                                    $movement = StockMovement::create([
                                                        'branch_id' => $branchId,
                                                        'product_id' => $variant->product_id,
                                                        'product_variant_id' => $variant->id,
                                                        'direction' => 'in',
                                                        'quantity' => $quantity,
                                                        'note' => __('Restock returned item from warranty claim #:id', ['id' => $record->id]),
                                                        'source_type' => get_class($record),
                                                        'source_id' => $record->id,
                                                    ]);

                                                    $stock = Stock::firstOrNew([
                                                        'branch_id' => $branchId,
                                                        'product_id' => $variant->product_id,
                                                        'product_variant_id' => $variant->id,
                                                    ], ['stock' => 0]);
                                                    $stock->stock += $quantity;
                                                    $stock->save();

                                                    if ($serials->isNotEmpty()) {
                                                        foreach ($serials as $serial) {
                                                            $serial->update([
                                                                'branch_id' => $branchId,
                                                                'status' => 'available',
                                                            ]);
                                                        }
                                                        $movement->productSerials()->syncWithoutDetaching($serials->pluck('id')->all());
                                                    }
                                                }
                                            } elseif (in_array($data['return_item_action'], ['damaged', 'scrap'], true) && $serials->isNotEmpty()) {
                                                // Pastikan serial bekas repair tidak tertinggal berstatus 'used' saat barang dinyatakan rusak/scrap.
                                                foreach ($serials as $serial) {
                                                    $serial->update([
                                                        'branch_id' => $branchId,
                                                        'status' => 'damaged',
                                                    ]);
                                                }
                                            }
                                        }

                                        // 3. Batalkan masa garansi item (VOID)
                                        if ($warranty) {
                                            $warranty->update([
                                                'status' => 'void',
                                                'notes' => trim(($warranty->notes ?? '')."\n".__('[System] Warranty voided (VOID) because the item was returned & refunded for Rp :amount', ['amount' => number_format($data['refund_amount'], 0, ',', '.')])),
                                            ]);
                                        }

                                        // 4. Update status klaim menjadi completed
                                        $actionText = match ($data['return_item_action']) {
                                            'restock' => __('Item physically restocked to warehouse'),
                                            'scrap' => __('Item physically scrapped'),
                                            default => __('Item marked as damaged for supplier claim'),
                                        };

                                        $record->update([
                                            'refund_amount' => $data['refund_amount'],
                                            'refund_payment_id' => $payment->id,
                                            'return_item_action' => $data['return_item_action'],
                                            'status' => 'completed',
                                            'solution' => __('Return & Refund approved for Rp :amount (:action).', ['amount' => number_format($data['refund_amount'], 0, ',', '.'), 'action' => $actionText]),
                                            'notes' => trim(($record->notes ?? '')."\n[Refund] ".$data['refund_reason']),
                                        ]);
                                    });

                                    Notification::make()
                                        ->title(__('Return & Refund Processed Successfully'))
                                        ->body(__('Refund of Rp :amount has been recorded and the warranty has been voided (VOID).', ['amount' => number_format($data['refund_amount'], 0, ',', '.')]))
                                        ->success()
                                        ->send();
                                }),
                            Action::make('take_job')
                                ->label(__('Take Job'))
                                ->icon('heroicon-m-hand-raised')
                                ->color('primary')
                                ->action(function (Set $set) {
                                    $set('handled_by', Auth::id());
                                    $set('status', 'in_progress');
                                })
                                ->visible(fn (Get $get) => $get('status') === 'pending' && (Auth::user()->hasRole(settingTenant('tenant_technical_roles', ['technician'])))),
                            Action::make('finish_job')
                                ->label(__('Complete Job'))
                                ->icon('heroicon-m-check-circle')
                                ->color('success')
                                ->action(function (Set $set) {
                                    $set('status', 'completed');
                                })
                                ->visible(fn (Get $get) => $get('status') === 'in_progress' && $get('handled_by') == Auth::id() && (Auth::user()->hasRole(settingTenant('tenant_technical_roles', ['technician'])))),
                        ]),

                        Grid::make(2)
                            ->columnSpanFull()
                            ->schema([
                                Textarea::make('solution')
                                    ->label('Solution / Action'),
                                Textarea::make('notes')
                                    ->label('Internal Notes'),
                            ]),
                    ])->columns(3),

                Section::make(__('Return & Refund Details'))
                    ->visible(fn ($record) => ! empty($record?->refund_payment_id))
                    ->schema([
                        TextEntry::make('refund_amount_display')
                            ->label('Refund Amount')
                            ->state(fn ($record) => 'Rp '.number_format($record?->refund_amount ?? 0, 0, ',', '.')),
                        TextEntry::make('refund_method_display')
                            ->label('Cash Outflow Method')
                            ->state(fn ($record) => $record?->refundPayment?->paymentMethod?->name ?? '-'),
                        TextEntry::make('return_action_display')
                            ->label('Physical Item Status')
                            ->state(function ($record) {
                                return match ($record?->return_item_action) {
                                    'restock' => __('Returned to Warehouse Stock (Restock)'),
                                    'scrap' => __('Discarded / Waste (Scrap)'),
                                    default => __('Damaged Item (Prepared for Supplier)'),
                                };
                            }),
                        TextEntry::make('refund_reason_display')
                            ->label('Return Reason')
                            ->state(fn ($record) => $record?->refundPayment?->refund_reason ?? '-'),
                    ])->columns(4),
            ]);
    }
}
