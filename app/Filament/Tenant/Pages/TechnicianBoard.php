<?php

namespace App\Filament\Tenant\Pages;

use App\Enums\Color;
use App\Enums\RepairDeviceStatus;
use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\Clients\Actions\ClientHistoryAction;
use App\Filament\Tenant\Resources\Repairs\Helpers\RepairFormLogic;
use App\Filament\Tenant\Resources\Repairs\Pages\Concerns\HandlesRepairItemSelection;
use App\Filament\Tenant\Resources\Repairs\Schemas\RepairFormItem;
use App\Models\Tenant\DeviceModel;
use App\Models\Tenant\Repair;
use App\Models\Tenant\RepairDevice;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Relaticle\Flowforge\Board;
use Relaticle\Flowforge\BoardPage;
use Relaticle\Flowforge\Column;
use Relaticle\Flowforge\Components\CardFlex;
use UnitEnum;

class TechnicianBoard extends BoardPage
{
    use HandlesRepairItemSelection;

    protected static string|null|\BackedEnum $navigationIcon = 'heroicon-o-view-columns';

    protected static ?string $navigationLabel = 'Technician Board';

    protected static string|UnitEnum|null $navigationGroup = 'Work In Progress';

    public function getTitle(): string
    {
        return __('Technician Board');
    }

    /**
     * Kosongkan heading & header bawaan Filament/Flowforge karena judul, tab, filter, dan search digabung 1 baris di view.
     */
    public function getHeading(): string
    {
        return '';
    }

    public function getHeader(): ?View
    {
        return null;
    }

    protected string $view = 'filament.tenant.pages.technician-board';

    public string $activeTab = 'board';

    protected function getBoardView(): string
    {
        return 'filament.tenant.pages.technician-board';
    }

    // canaccess
    public static function canAccess(): bool
    {
        if (! tenant_has_service_module() || ! tenant()->hasFeatureCode(TenantFeature::KANBAN_TECHNICIAN)) {
            return false;
        }

        return Auth::user()?->hasRole(array_merge(
            (array) settingTenant('tenant_technical_roles', ['technician']),
            (array) settingTenant('tenant_bypass_roles', ['owner'])
        ));
    }

    public function moveCard(
        string $cardId,
        string $targetColumnId,
        ?string $afterCardId = null,
        ?string $beforeCardId = null
    ): void {
        $card = RepairDevice::find($cardId);

        // Cegah perpindahan keluar dari status QC jika melalui drag-and-drop
        if ($card && $card->status === RepairDeviceStatus::QC && $targetColumnId !== RepairDeviceStatus::QC->value) {
            Notification::make()
                ->title(__('QC Status Locked'))
                ->body(__('QC status cannot be moved manually. Please click the card to fill out the QC result form.'))
                ->warning()
                ->send();

            return;
        }

        parent::moveCard($cardId, $targetColumnId, $afterCardId, $beforeCardId);
    }

    protected function isReadOnlyStatus(?RepairDeviceStatus $status): bool
    {
        return in_array($status?->value, [
            RepairDeviceStatus::Todo->value,
            RepairDeviceStatus::Escalated->value,
            RepairDeviceStatus::ReadyPickup->value,
            RepairDeviceStatus::Done->value,
            RepairDeviceStatus::NotPossible->value,
            RepairDeviceStatus::Cancel->value,
        ]);
    }

    protected function mutateRecordDataForForm(array $data, Model $record): array
    {
        $data['repair_photos'] = $record->repairPhotos->mapWithKeys(function ($photo) {
            $photoArr = $photo->toArray();
            if (isset($photoArr['path'])) {
                if (is_string($photoArr['path'])) {
                    $decoded = json_decode($photoArr['path'], true);
                    $photoArr['path'] = is_array($decoded) ? $decoded : [$photoArr['path']];
                }
                if (is_array($photoArr['path'])) {
                    $photoArr['path'] = array_values($photoArr['path']);
                }
            }

            return [(string) Str::uuid() => $photoArr];
        })->toArray();

        $data['repair_items'] = RepairFormLogic::mapRepairItemsForForm($record->repairItems);
        $data['technicians'] = $record->technicians->mapWithKeys(fn ($tech) => [(string) Str::uuid() => $tech->toArray()])->toArray();

        return $data;
    }

    public function board(Board $board): Board
    {
        return $board
            ->headerToolbar()
            // Pencarian mencakup model, brand, kode tiket, dan nama pelanggan sehingga tidak perlu dropdown filter terpisah
            ->searchable(['model', 'brand.name', 'repair.code', 'repair.client.name'])
            ->query($this->getEloquentQuery())
            ->recordTitleAttribute('brand_model')
            ->columnIdentifier('status')
            ->positionIdentifier('position')
            ->cardsPerColumn(10)
            // Uncomment if you add a 'position' column to your database for ordering within columns
            // ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            // ->filters([
            //     SelectFilter::make('brand')
            //         ->relationship('brand', 'name'),
            //     Filter::make('waiting_confirmation')->query(fn($q) =>
            //         $q->where('status', RepairDeviceStatus::WaitingConfirmation->value)
            //     ),
            //     Filter::make('not_possible')->query(fn($q) =>
            //         $q->where('status', RepairDeviceStatus::NotPossible->value)
            //     ),
            //     Filter::make('cancel')->query(fn($q) =>
            //         $q->where('status', RepairDeviceStatus::Cancel->value)
            //     ),
            // ])
            ->cardSchema(
                fn (Schema $schema) => $schema->components([
                    TextEntry::make('brand_model')
                        // ->label('Diterima Oleh')
                        ->hiddenLabel()
                        // ->color('gray')
                        ->size('m')
                        ->weight(FontWeight::SemiBold)
                        ->formatStateUsing(function ($state, $record) {
                            $deviceType = $record->deviceType->name;

                            return $deviceType.' - '.$state;
                        }),
                    // TextEntry::make('repair.created_at')
                    //     // ->label('Repair Masuk')
                    //     ->hiddenLabel()
                    //     ->icon('heroicon-o-calendar')
                    //     ->color('gray')
                    //     ->size('sm')
                    //     ->formatStateUsing(function ($state, $record) {
                    //         // dd($record->repair->createdBy()->get());
                    //         // $createdBy = $record->repair->createdBy()->first();
                    //         return Carbon::parse($state)->locale('id')->translatedFormat('d F Y H:i');
                    //     }),
                    CardFlex::make([
                        TextEntry::make('repair.client.name')->label('Client'),
                        TextEntry::make('repair.code')->label('Repair Code'),
                        // TextEntry::make('due_date')->icon('heroicon-o-calendar'),
                        // ImageEntry::make('assignee.avatar_url')->circular()->size(24),
                    ])
                        ->justify('between')  // Horizontal: 'start', 'end', 'between', 'center'
                        ->align('center'),    // Vertical: 'start', 'end', 'center'.

                    CardFlex::make([
                        TextEntry::make('repair.created_at')
                            ->hiddenLabel()
                            ->badge()
                            ->icon('heroicon-o-calendar')
                            ->formatStateUsing(function ($state, $record) {
                                // dd($record->repair->createdBy()->get());
                                // $createdBy = $record->repair->createdBy()->first();
                                return Carbon::parse($state)->locale(app()->getLocale())->translatedFormat('d F Y');
                            }),

                        TextEntry::make('repair.created_at')
                            ->hiddenLabel()
                            ->badge()
                            ->icon('heroicon-o-clock')
                            ->formatStateUsing(function ($state) {
                                return Carbon::parse($state)->locale(app()->getLocale())->translatedFormat('H:i');
                            }),
                    ]),

                    CardFlex::make([
                        TextEntry::make('repair.createdBy.name')
                            ->hiddenLabel()
                            ->badge()
                            ->icon(Heroicon::OutlinedUser)

                            // ->default('Sistem / Tidak Diketahui') // <--- Tambahkan ini agar tetap muncul saat null
                            // ATAU opsi ke-2 menggunakan state() jika Anda ingin kendali penuh:

                            ->state(function (?Model $record) {
                                // dd($record->repair?->createdBy);
                                return $record->repair?->createdBy?->name ?? __('System / Unknown');
                            }),
                    ]),
                ])
            )
            ->columns(
                collect(RepairDeviceStatus::cases())
                    ->reject(fn (RepairDeviceStatus $status) => in_array($status, [
                        RepairDeviceStatus::Done,
                        RepairDeviceStatus::NotPossible,
                        RepairDeviceStatus::Cancel,
                    ]))
                    ->sortBy(fn (RepairDeviceStatus $status, int $key) => match ($status) {
                        RepairDeviceStatus::Escalated => -1,
                        RepairDeviceStatus::Todo => -2,
                        default => $key,
                    })
                    ->values()
                    ->map(
                        fn (RepairDeviceStatus $status) => Column::make($status->value)
                            ->label($status->getLabel())
                            ->color($status->getColor())
                            ->icon($status->getIcon())
                    )->toArray()
            )
            ->recordActions([
                Action::make('handoverToSoftware')
                    ->label(__('Hardware Done - Hand Over to Software'))
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading(__('Hand Over to Software Team'))
                    ->modalDescription(__('Mark the hardware stage as complete and return to To Do for software technicians?'))
                    ->visible(fn (?Model $record) => $record && $record->status === RepairDeviceStatus::InProgress && $record->current_stage !== 'software')
                    ->action(function (Model $record) {
                        $record->update([
                            'current_stage' => 'software',
                            'status' => RepairDeviceStatus::Todo,
                        ]);
                        Notification::make()
                            ->title(__('Successfully handed over to the Software queue'))
                            ->success()
                            ->send();
                    }),

                Action::make('clickCard')
                    ->extraAttributes(['style' => 'display: none !important;'])
                    ->action(function (Model $record, $livewire) {
                        if ($this->isReadOnlyStatus($record->status)) {
                            $livewire->replaceMountedAction('view', [], ['recordKey' => $record->getKey()]);
                        } else {
                            $livewire->replaceMountedAction('edit', [], ['recordKey' => $record->getKey()]);
                        }
                    }),

                ViewAction::make()
                    ->visible(fn (?Model $record) => $record === null || $this->isReadOnlyStatus($record->status))
                    ->schema($this->getEditFormSchema())
                    ->modalWidth('7xl')
                    ->modalHeading(__('View Repair Device Data'))
                    ->mutateRecordDataUsing(fn (array $data, Model $record): array => $this->mutateRecordDataForForm($data, $record)),

                EditAction::make()
                    ->hidden(fn (?Model $record) => $record !== null && $this->isReadOnlyStatus($record->status))
                    ->schema($this->getEditFormSchema())
                    ->modalWidth('7xl')
                    ->modalHeading(__('Edit Repair Device Data'))
                    ->mutateRecordDataUsing(fn (array $data, Model $record): array => $this->mutateRecordDataForForm($data, $record))
                    ->using(function (Model $record, array $data): Model {
                        // Handle QC Status
                        $qcStatus = $data['qc_status'] ?? null;
                        $qcNotes = $data['qc_notes'] ?? null;
                        unset($data['qc_status'], $data['qc_notes']);

                        $record->update($data);

                        // Sync repair_photos
                        $photos = $data['repair_photos'] ?? [];
                        $existingPhotoIds = collect($photos)->pluck('id')->filter()->toArray();
                        $record->repairPhotos()->whereNotIn('id', $existingPhotoIds)->delete();

                        foreach ($photos as $photo) {
                            $photoData = Arr::except($photo, ['created_at', 'updated_at']);

                            if (isset($photoData['path']) && is_array($photoData['path'])) {
                                $photoData['path'] = array_values($photoData['path']);
                            }

                            if (! empty($photo['id'])) {
                                $record->repairPhotos()->find($photo['id'])?->update($photoData);
                            } else {
                                $record->repairPhotos()->create($photoData);
                            }
                        }

                        // Sync repair_items
                        $items = $data['repair_items'] ?? [];
                        $repair = $record->repair;
                        RepairFormLogic::syncRepairItems(
                            $record,
                            $items,
                            $repair?->branch_id ?? session('current_branch_id'),
                            $repair?->code
                        );

                        // Invoice recalculation is now handled automatically by the RepairItem model events (saved/deleted).

                        // Sync technicians relasi yang berhubungan dengan repair device ke teknisi
                        $technicians = $data['technicians'] ?? [];
                        $existingTechIds = collect($technicians)->pluck('id')->filter()->toArray();
                        $record->technicians()->whereNotIn('id', $existingTechIds)->delete();

                        foreach ($technicians as $tech) {
                            $techData = Arr::except($tech, ['created_at', 'updated_at']);
                            if (! empty($tech['id'])) {
                                $record->technicians()->find($tech['id'])?->update($techData);
                            } else {
                                $record->technicians()->create($techData);
                            }
                        }

                        if ($record->status === RepairDeviceStatus::QC) {
                            if ($qcStatus === 'passed') {
                                $record->update(['status' => RepairDeviceStatus::ReadyPickup]);
                            } elseif ($qcStatus === 'failed') {
                                $record->update([
                                    'status' => RepairDeviceStatus::InProgress,
                                    'notes' => trim(($record->notes ?? '')."\n\n[QC Failed]: ".$qcNotes),
                                ]);
                            }
                        }

                        return $record;
                    }),
            ])
            ->cardAction('clickCard');
    }

    public function getEloquentQuery(): Builder
    {
        $query = RepairDevice::query()
            ->whereNotIn('status', [
                RepairDeviceStatus::Done->value,
                RepairDeviceStatus::NotPossible->value,
                RepairDeviceStatus::Cancel->value,
            ]);

        $user = Auth::user();
        if (! $user || $user->hasRole(array_merge((array) settingTenant('tenant_bypass_roles', ['owner'])))) {
            return $query;
        }

        $hasSoftwareSkill = false;
        $userAssignmentIds = [];

        if ($user->employees) {
            $userAssignmentIds = $user->employees->assignments->pluck('id')->toArray();

            if ($user->employees->skills) {
                foreach ($user->employees->skills as $skill) {
                    $name = strtolower($skill->skillSpecialization?->name ?? '');
                    if (str_contains($name, 'software') || str_contains($name, 'os') || str_contains($name, 'program')) {
                        $hasSoftwareSkill = true;
                        break;
                    }
                }
            }
        }

        return $query->where(function ($q) use ($hasSoftwareSkill, $userAssignmentIds) {
            // KONDISI A: Antrean Bebas (Todo & Escalated)
            $q->where(function ($qPool) use ($hasSoftwareSkill) {
                $qPool->whereIn('status', [
                    RepairDeviceStatus::Todo->value,
                    RepairDeviceStatus::Escalated->value,
                ]);

                if ($hasSoftwareSkill) {
                    $qPool->where('current_stage', 'software');
                } else {
                    $qPool->where(function ($qStage) {
                        $qStage->whereNull('current_stage')
                            ->orWhere('current_stage', '!=', 'software');
                    });
                }
            })
            // KONDISI B: Meja Kerja Pribadi (Checking, InProgress, dll)
                ->orWhere(function ($qPrivate) use ($userAssignmentIds, $hasSoftwareSkill) {
                    $qPrivate->whereNotIn('status', [
                        RepairDeviceStatus::Todo->value,
                        RepairDeviceStatus::Escalated->value,
                    ])
                        ->whereHas('technicians', function ($qTech) use ($userAssignmentIds) {
                            $qTech->whereIn('employee_assignment_id', $userAssignmentIds);
                        });

                    // STRICT MODE: Sembunyikan tiket tahap software dari meja teknisi hardware
                    if (! $hasSoftwareSkill) {
                        $qPrivate->where(function ($qStage) {
                            $qStage->whereNull('current_stage')
                                ->orWhere('current_stage', '!=', 'software');
                        });
                    }
                });
        });
    }

    protected function getEditFormSchema(): array
    {
        $checkAddItems = fn (Get $get, $livewire) => true;

        return [
            Grid::make(12)
                ->schema([
                    Section::make(__('Quality Control (QC)'))
                        ->columnSpanFull()
                        ->description(__('This form only appears when the device is in the QC stage.'))
                        ->visible(fn (?Model $record) => $record && $record->status === RepairDeviceStatus::QC)
                        ->schema([
                            Radio::make('qc_status')
                                ->label('Quality Control Result')
                                ->inline()
                                ->options([
                                    'passed' => __('Passed QC (Move to Ready for Pickup)'),
                                    'failed' => __('Failed QC (Return to In Progress)'),
                                ])
                                ->required()
                                ->live(),
                            Textarea::make('qc_notes')
                                ->label('QC Notes')
                                ->placeholder(__('Write inspection details or reason for failure...'))
                                ->required(fn (Get $get) => $get('qc_status') === 'failed'),
                        ]),

                    Grid::make(1)
                        ->columnSpan(7)
                        ->schema([
                            Hidden::make('device_type_id'),
                            Hidden::make('repair_photos')->default([]),

                            Section::make(__('Device Information'))
                                ->columnSpan(7)
                                ->schema([
                                    Grid::make(2)
                                        ->schema([
                                            TextEntry::make('customer_name')
                                                ->label('Customer Name')
                                                ->state(function (?Model $record) {
                                                    if (! $record) {
                                                        return '-';
                                                    }
                                                    if ($record instanceof RepairDevice) {
                                                        return $record->repair?->client?->name ?? '-';
                                                    } elseif ($record instanceof Repair) {
                                                        return $record->client?->name ?? '-';
                                                    }

                                                    return '-';
                                                })
                                                ->action(ClientHistoryAction::make(Action::class, 'client_history_modal')),
                                            TextEntry::make('repair_code')
                                                ->label('Repair No.')
                                                ->state(function (?Model $record) {
                                                    if (! $record) {
                                                        return '-';
                                                    }
                                                    if ($record instanceof RepairDevice) {
                                                        return $record->repair?->code ?? '-';
                                                    } elseif ($record instanceof Repair) {
                                                        return $record->code ?? '-';
                                                    }

                                                    return '-';
                                                }),
                                        ]),
                                    Grid::make(3)
                                        ->schema([
                                            TextEntry::make('brand_model_color')
                                                ->label('Brand / Model / Color')
                                                ->state(function (?Model $record) {
                                                    if (! $record) {
                                                        return '-';
                                                    }
                                                    $brand = $record->brand?->name ?? '-';
                                                    $model = $record->model ?? '-';
                                                    $color = $record->color ?? '-';

                                                    return "{$brand} {$model} {$color}";
                                                }),
                                        ]),
                                    // Select::make('status')
                                    //     ->inlineLabel()
                                    //     // ->label('Status Pengerjaan')
                                    //     ->options(\App\Enums\RepairDeviceStatus::class)
                                    //     ->required(),
                                    Grid::make(2)
                                        ->schema([
                                            Actions::make([

                                                Action::make('info_tambahan')
                                                    ->label(__('Device Info & Accessories'))
                                                    ->icon('heroicon-o-information-circle')
                                                    // ->color('info')
                                                    ->modalHeading(__('Device Details'))
                                                    ->modalDescription(__('IMEI/SN information and included device accessories.'))
                                                    ->modalSubmitAction(false) // Sembunyikan tombol submit karena hanya untuk melihat data
                                                    ->modalCancelActionLabel(__('Close'))
                                                    ->fillForm(function (Get $get, ?Model $record) {
                                                        $imei = $record?->imei ?? '-';
                                                        $sn = $record?->serial_number ?? '-';

                                                        return [
                                                            'status' => $record?->status,
                                                            'color' => $record?->color,
                                                            'model' => $record?->model,
                                                            'serial_number' => $record?->serial_number,
                                                            'imei' => $record?->imei,
                                                            'imei_sn_modal' => "{$imei} / {$sn}",
                                                            'accessories_modal' => $get('accessories') ?? $record?->accessories,
                                                            'problems' => $get('problems') ?? $record?->problems,
                                                        ];
                                                    })
                                                    ->schema([
                                                        Section::make(__('Device Information'))
                                                            ->columns(3)
                                                            ->schema([
                                                                Select::make('device_type_id')
                                                                    ->label('Device Type')
                                                                    ->relationship('deviceType', 'name')
                                                                    ->live()
                                                                    ->disabled(),
                                                                Select::make('brand_id')
                                                                    ->label('Brand')
                                                                    ->placeholder(__('Select'))
                                                                    ->searchable()
                                                                    ->preload()
                                                                    ->disabled()
                                                                    ->relationship(
                                                                        'brand',
                                                                        'name',
                                                                        modifyQueryUsing: fn ($query) => $query->forDevice(),
                                                                    ),
                                                                Select::make('status')
                                                                    ->label('Work Status')
                                                                    ->options(RepairDeviceStatus::class)
                                                                    ->disabled(),
                                                                TextInput::make('color')
                                                                    ->label('Color')
                                                                    ->disabled()
                                                                    ->autocomplete('off')
                                                                    ->datalist(
                                                                        collect(Color::cases())
                                                                            ->reject(fn ($color) => $color === Color::Custom)
                                                                            ->map(fn ($color) => $color->label())
                                                                            ->values()
                                                                            ->toArray()
                                                                    ),
                                                                // TextInput::make('model')
                                                                Select::make('model')
                                                                    ->label('Model')
                                                                    ->placeholder(__('Select'))
                                                                    ->optionsLimit(10)
                                                                    ->required()
                                                                    ->searchable()
                                                                    ->options(function (Get $get) {
                                                                        $brandId = $get('brand_id');
                                                                        $deviceTypeId = $get('device_type_id');

                                                                        if (! $brandId || ! $deviceTypeId) {
                                                                            return [];
                                                                        }

                                                                        // Pluck name as both key and value to save as string
                                                                        return DeviceModel::query()
                                                                            ->where('brand_id', $brandId)
                                                                            ->where('device_type_id', $deviceTypeId)
                                                                            ->pluck('name', 'name');
                                                                    }),
                                                                TextInput::make('serial_number')
                                                                    ->label('Serial Number')
                                                                    ->numeric(),
                                                                TextInput::make('imei')
                                                                    ->label('IMEI')
                                                                    ->numeric(),
                                                            ]),
                                                        Section::make(__('Details'))
                                                            ->columns(2)
                                                            ->schema([
                                                                Textarea::make('accessories_modal')
                                                                    ->label('Included Accessories')
                                                                    ->disabled(),
                                                                Textarea::make('problems')
                                                                    ->label('Complaint (From CS)')
                                                                    ->disabled(),
                                                            ]),
                                                    ]),
                                                RepairFormLogic::getDokumenGambarAction(),
                                            ])
                                                ->columns(2)
                                                ->columnSpanFull(),
                                        ]),
                                ]),

                            Section::make(__('Technician'))
                                ->columnSpan(7)
                                ->compact()
                                ->collapsed()
                                ->schema([
                                    RepairFormLogic::getTechniciansRepeater(null, true)->hiddenLabel(),

                                ]),

                            RepairFormItem::schema(null, $checkAddItems)
                                ->columnSpan(7),

                        ]),
                    Grid::make(2)
                        ->columnSpan(5)
                        ->schema([
                            Section::make(__('Cost Breakdown'))
                                ->columnSpan(2)
                                ->columns(3)
                                ->schema([
                                    TextEntry::make('total_harga')
                                        ->label('Total Price')
                                        ->state(function (?Model $record) {
                                            $invoice = $record instanceof RepairDevice
                                                ? $record->repair?->repairInvoice
                                                : ($record instanceof Repair ? $record->repairInvoice : null);

                                            return $invoice?->grand_total ?? 0;
                                        })
                                        ->money('IDR', locale: 'id', decimalPlaces: 0),
                                    TextEntry::make('dp_terbayar')
                                        ->label('DP / Paid')
                                        ->state(function (?Model $record) {
                                            $invoice = $record instanceof RepairDevice
                                                ? $record->repair?->repairInvoice
                                                : ($record instanceof Repair ? $record->repairInvoice : null);

                                            return $invoice?->paid_amount ?? 0;
                                        })
                                        ->money('IDR', locale: 'id', decimalPlaces: 0),
                                    TextEntry::make('sisa_bayar')
                                        ->label('Remaining Balance')
                                        ->state(function (?Model $record) {
                                            $invoice = $record instanceof RepairDevice
                                                ? $record->repair?->repairInvoice
                                                : ($record instanceof Repair ? $record->repairInvoice : null);

                                            return $invoice?->remaining_amount ?? 0;
                                        })
                                        ->money('IDR', locale: 'id', decimalPlaces: 0),
                                ]),

                            Textarea::make('problems')
                                ->columnSpanFull()
                                ->label('Complaint (From CS)')
                                ->disabled(),
                            Textarea::make('diagnosis')
                                ->label('Diagnosis'),
                            Textarea::make('notes')
                                ->label('Additional Notes (Optional)'),
                            RepairFormLogic::getChecklistRepeater()->columnSpanFull(),

                        ]),

                ]),

        ];
    }
}
