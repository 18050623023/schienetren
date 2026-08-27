<?php

namespace App\Filament\Tenant\Resources\Repairs\Schemas;

use App\Enums\Color;
use App\Models\Tenant\ChecklistTemplate;
use App\Models\Tenant\ProductVariant;
use App\Models\Tenant\Repair;
use App\Models\Tenant\RepairTechnician;
use App\Services\DatabaseService;
use Filament\Actions\Action;
use Filament\Forms\Components\Actions\Action as FormsAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use YousefAman\ModalRepeater\Column;
use YousefAman\ModalRepeater\ModalRepeater;
use Filament\Tables\Columns\ImageColumn;

use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class RepairFormDevice
{
    public static function getNestedFieldValue(?Get $get, string $field, ?Get $parentGet = null)
    {
        $val = null;

        if ($get) {
            $val = $get($field)
                ?? $get("../{$field}")
                ?? $get("../../{$field}")
                ?? $get("../../../{$field}");
        }

        if (($val === null || $val === 'null') && $parentGet) {
            $val = $parentGet($field)
                ?? $parentGet("../{$field}")
                ?? $parentGet("../../{$field}")
                ?? $parentGet("../../../{$field}");
        }

        return $val;
    }

    public static function getActiveTechniciansOptions(Get $get, ?Get $parentGet = null): array
    {
        $branchId = session('current_branch_id') ?? self::getNestedFieldValue($get, 'branch_id', $parentGet);

        return \App\Models\Tenant\EmployeeAssignment::with(['employee.user', 'branch'])
            ->whereHas('employee', fn($query) => $query->where('is_active', true))
            ->when($branchId, fn($query) => $query->where('branch_id', $branchId))
            ->where(fn($query) => $query->whereNull('end_date')->orWhere('end_date', '>=', now()))
            ->get()
            ->mapWithKeys(fn($a) => [$a->id => ($a->employee?->name ?? 'Unknown') . ($a->branch ? ' - ' . $a->branch->name : '')])
            ->toArray();
    }

    public static function deviceForm(?Get $parentGet = null): array
    {
        $checkAddItems = function (Get $get, $livewire) use ($parentGet): bool {
            $val = self::getNestedFieldValue($get, 'add_items', $parentGet);

            if ($val !== null) {
                return (bool) $val;
            }

            if (isset($livewire->data['add_items'])) {
                return (bool) $livewire->data['add_items'];
            }

            return true;
        };

        return [
            Grid::make(12)
                // ->columnSpan(1)
                ->schema([
                    Grid::make(12)
                        ->columnSpan(fn(Get $get, $livewire) => $checkAddItems($get, $livewire) ? 5 : 12)
                        ->schema([
                            Grid::make(3)
                                ->live()
                                ->columnSpan(fn(Get $get, $livewire) => $checkAddItems($get, $livewire) ? 12 : 6)
                                ->schema([
                                    Select::make('device_type_id')
                                        ->relationship('deviceType', 'name')
                                        ->live()
                                        ->required()
                                        ->default(1)
                                        ->afterStateUpdated(function ($state, Set $set) {
                                            $set(
                                                'checklist',
                                                ChecklistTemplate::query()
                                                    ->where('device_type_id', $state)
                                                    ->where('is_active', true)
                                                    ->get()
                                                    ->map(fn($template) => [
                                                        'checklist_template_id' => $template->id,
                                                        'name' => $template->name,
                                                        'status' => null,
                                                        'note' => null,
                                                    ])
                                                    ->toArray()
                                            );
                                        }),
                                    Select::make('brand_id')
                                        ->placeholder('pilih')
                                        ->searchable()
                                        ->preload()
                                        ->required()
                                        ->relationship(
                                            'brand',
                                            'name',
                                            modifyQueryUsing: fn($query) => $query->forDevice(),
                                        )
                                        ->createOptionForm([
                                            Grid::make()
                                                ->columns(3)
                                                ->schema([

                                                    TextInput::make('name')
                                                        ->required()
                                                        ->label('Brand Name'),
                                                    Select::make('type')
                                                        ->default('device')
                                                        ->disabled()
                                                        ->dehydrated(true)
                                                        ->options(
                                                            app(DatabaseService::class)->getEnumValues('brands', 'type')
                                                        ),
                                                    Textarea::make('description'),
                                                ]),
                                        ]),
                                    Select::make('status')
                                        ->label('Status Pengerjaan')
                                        ->options(\App\Enums\RepairDeviceStatus::class)
                                        ->default('todo')
                                        ->disabled()
                                        ->dehydrated(false),
                                    TextInput::make('color')
                                        ->label('Warna')
                                        ->required()
                                        ->autocomplete('off')
                                        ->datalist(
                                            collect(Color::cases())
                                                ->reject(fn($color) => $color === Color::Custom)
                                                ->map(fn($color) => $color->label())
                                                ->values()
                                                ->toArray()
                                        ),
                                    TextInput::make('model')
                                        ->required(),
                                    TextInput::make('serial_number')
                                        ->numeric(),
                                    TextInput::make('imei')
                                        ->numeric(),

                                    Toggle::make('is_assign_technician')
                                        ->columnSpan(1)
                                        ->live()
                                        ->label('Assign Technician')
                                        ->default(false)
                                        ->visible(fn(Get $get) => empty($get('id')) || empty($get('technicians')))
                                        ->afterStateUpdated(function ($state, Set $set) {
                                            if (!$state) {
                                                $set('primary_technician_id', null);
                                                $set('technicians', []);
                                            }
                                        }),

                                    Select::make('primary_technician_id')
                                        ->columnSpan(2)
                                        ->live()
                                        ->label('Pilih Teknisi Utama')
                                        ->visible(fn(Get $get) => (empty($get('id')) || empty($get('technicians'))) && $get('is_assign_technician'))
                                        ->options(function (Get $get) use ($parentGet) {
                                            return self::getActiveTechniciansOptions($get, $parentGet);
                                        })
                                        ->afterStateUpdated(function ($state, Set $set) {
                                            if ($state) {
                                                $set('technicians', [
                                                    (string) \Illuminate\Support\Str::uuid() => [
                                                        'employee_assignment_id' => $state,
                                                        'role' => 'primary',
                                                    ]
                                                ]);
                                            } else {
                                                $set('technicians', []);
                                            }
                                        })
                                        ->dehydrated(false),

                                    Repeater::make('technicians')
                                        ->relationship('technicians')
                                        ->columnSpanFull()
                                        ->visible(fn(Get $get) => filled($get('id')) && !empty($get('technicians')))
                                        ->dehydrated(true)
                                        ->addActionLabel('Tambah Teknisi (Asisten/QC)')
                                        ->schema([
                                            Select::make('employee_assignment_id')
                                                ->label('Teknisi')
                                                ->options(function (Get $get) use ($parentGet) {
                                                    return self::getActiveTechniciansOptions($get, $parentGet);
                                                })
                                                ->required(),
                                            Select::make('role')
                                                ->label('Peran')
                                                ->options(app(DatabaseService::class)->getEnumValues('repair_technicians', 'role'))
                                                ->default('assistant')
                                                ->required(),
                                        ]),

                                    Actions::make([
                                        Action::make('dokumen_gambar')
                                            ->label('Dokumentasi Foto')
                                            ->icon('heroicon-o-photo')
                                            ->fillForm(fn (Get $get) => [
                                                'gallery' => $get('repair_photos') ?? [],
                                            ])
                                            ->action(function (array $data, Set $set) {
                                                $set('repair_photos', $data['gallery'] ?? []);
                                            })
                                            ->form([
                                                Repeater::make('gallery')
                                                    ->label('Galeri Foto Servis')
                                                    ->schema([
                                                        Hidden::make('taken_by')
                                                            ->default(fn() => Auth::id()),
                                                        Select::make('type')
                                                            ->label('Tipe')
                                                            ->options(app(DatabaseService::class)->getEnumValues('repair_photos', 'type'))
                                                            ->default('before')
                                                            ->required(),
                                                        FileUpload::make('path')
                                                            ->label('Foto')
                                                            ->image()
                                                            ->directory(function () use ($parentGet) {
                                                                $code = $parentGet('code');
                                                                if (empty($code)) {
                                                                    return 'images/repair_photos/temp/';
                                                                }
                                                                return 'images/repair_photos/' . $code . '/';
                                                            })
                                                            ->getUploadedFileNameForStorageUsing(
                                                                fn(TemporaryUploadedFile $file, callable $get): string => $get('type') . '-' . now()->timestamp . '.' . $file->getClientOriginalExtension(),
                                                            )
                                                            ->dehydrateStateUsing(function ($state) {
                                                                if (is_array($state)) {
                                                                    return reset($state);
                                                                }
                                                                return $state;
                                                            })
                                                            ->required(),
                                                    ])
                                                    ->grid(3)
                                                    ->addActionLabel('Tambah Foto Baru')
                                                    ->collapsible()
                                            ])
                                            ->modalHeading('Dokumentasi Perbaikan')
                                            ->modalWidth('4xl'),
                                    ])
                                    ->columnSpan(2),
                                    Hidden::make('repair_photos')->default([]),
                                ]),
                            ModalRepeater::make('checklist')
                                ->live()
                                ->columnSpan(fn(Get $get, $livewire) => $checkAddItems($get, $livewire) ? 12 : 6)
                                ->modalColumns(7)
                                ->modalWidth('3xl')
                                ->default(function (Get $get, string $operation) {
                                    if ($operation !== 'create') {
                                        return [];
                                    }

                                    $deviceTypeId = $get('device_type_id') ?? 1;
                                    return ChecklistTemplate::query()
                                        ->where('device_type_id', $deviceTypeId)
                                        ->where('is_active', true)
                                        ->get()
                                        ->map(fn($template) => [
                                            'checklist_template_id' => $template->id,
                                            'name' => $template->name,
                                            'status' => null,
                                            'note' => null,
                                        ])
                                        ->toArray();
                                })
                                // ->columnSpanFull()
                                ->tableColumns([
                                    Column::make('name'),
                                    Column::make('status'),
                                    Column::make('note'),
                                ])
                                ->schema([
                                    Hidden::make('checklist_template_id'),

                                    TextInput::make('name')
                                        ->label('Item')
                                        ->columnSpan(2)
                                        ->dehydrated(),

                                    ToggleButtons::make('status')
                                        ->label('Status')
                                        ->columnSpan(3)
                                        ->options([
                                            'normal' => 'Normal',
                                            'damaged' => 'Rusak',
                                            'missing' => 'Tidak Ada',
                                        ])
                                        ->colors([
                                            'normal' => 'success',
                                            'damaged' => 'danger',
                                            'missing' => 'warning',
                                        ])
                                        ->inline(),
                                    TextInput::make('note')
                                        ->label('Catatan')
                                        ->columnSpan(2),
                                ])
                        ]),

                    RepairFormItem::schema($parentGet, $checkAddItems),

                ]),
            Grid::make()
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    Textarea::make('problems'),
                    Textarea::make('diagnosis'),
                    Textarea::make('accessories')
                        ->label('Kelengkapan bawaan'),
                    Textarea::make('notes'),
                ]),
        ];
    }
}
