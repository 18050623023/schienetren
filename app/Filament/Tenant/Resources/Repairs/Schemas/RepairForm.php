<?php

namespace App\Filament\Tenant\Resources\Repairs\Schemas;

use App\Enums\Color;
use App\Filament\Tenant\Resources\Branches\BranchResource;
use App\Models\Tenant\Branch;
use App\Models\Tenant\ChecklistTemplate;
use App\Services\RepairService;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use YousefAman\ModalRepeater\Column;
use YousefAman\ModalRepeater\ModalRepeater;

class RepairForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(5)
            ->components([
                Grid::make(3)
                    ->columnSpan(fn (Get $get) => $get('add_items') ? 3 : 5)
                    ->schema([
                        TextInput::make('code')
                            ->label('Repair Code')
                            ->default(function (Get $get) {
                                $branchId = session('current_branch_id') ?? $get('branch_id');

                                if (empty($branchId)) {
                                    return null;
                                }

                                $branch = Branch::find($branchId);

                                if (! $branch) {
                                    return null;
                                }

                                return app(RepairService::class)->generateRepairCode($branch)['code'];
                            })
                            ->disabled()
                            ->dehydrated()
                            ->required(),

                        Select::make('branch_id')
                            ->live()
                            ->preload()
                            ->required()
                            ->searchable()
                            ->label('Branch')
                            ->relationship('branch', 'name')
                            ->visible(fn () => empty(session('current_branch_id')))
                            // ->default(fn () => session('current_branch_id'))
                            ->afterStateUpdated(function (?int $state, Set $set) {
                                if (blank($state)) {
                                    $set('code', null);

                                    return;
                                }

                                $branch = Branch::find($state);

                                if (! $branch) {
                                    $set('code', null);

                                    return;
                                }

                                $set(
                                    'code',
                                    app(RepairService::class)->generateRepairCode($branch)['code']
                                );
                            })
                            ->suffixAction(
                                Action::make('add_branch')
                                    ->icon('heroicon-o-plus')
                                    ->url(BranchResource::getUrl('create'))
                                    ->openUrlInNewTab()
                                    ->tooltip('Add Branch')
                            ),

                        Hidden::make('branch_id')
                            ->default(fn () => session('current_branch_id'))
                            ->visible(fn () => filled(session('current_branch_id')))
                            ->dehydrated(true),

                        Select::make('client_id')
                            ->live()
                            ->preload()
                            ->required()
                            ->searchable()
                            ->relationship('client', 'name')
                            ->suffixAction(
                                Action::make('add_client')
                                    ->icon('heroicon-o-plus')
                                    ->url(route('filament.tenant.resources.clients.create'))
                                    ->openUrlInNewTab()
                                    ->tooltip('Add Client')
                            ),
                        DateTimePicker::make('delivered_at')
                            ->default(now()),
                        Select::make('received_by')
                            ->live()
                            ->default(Auth::user()->id)
                            ->relationship(
                                'receivedBy',
                                'name',
                                modifyQueryUsing: function (Builder $query, Get $get) {
                                    $branchId = $get('branch_id');

                                    if (! $branchId) {
                                        $query->whereRaw('1 = 0');

                                        return;
                                    }

                                    $query->inBranch($branchId);
                                },
                            ),
                        Textarea::make('notes')
                            ->columnSpan(fn () => empty(session('current_branch_id')) ? 1 : 2),

                        Toggle::make('multiple_devices')
                            ->live()
                            ->default(false),

                        Toggle::make('add_items')
                            ->live()
                            ->dehydrated(false),

                        Repeater::make('repair_devices')
                            ->live()
                            ->addable(false)
                            ->deletable(false)
                            ->columnSpanFull()
                            ->relationship('repairDevices')
                            ->dehydrated(fn (Get $get) => !$get('multiple_devices'))
                            ->visible(fn (Get $get) => !$get('multiple_devices'))
                            ->schema(function (Get $get) {
                                return RepairFormHelper::deviceForm($get);
                            }),
                        ModalRepeater::make('repair_devices')
                            ->live()
                            ->cloneable()
                            ->modalColumns(5)
                            ->columnSpanFull()
                            ->modalWidth('5xl')
                            ->relationship('repairDevices')
                            ->emptyLabel('No items added yet.')
                            ->dehydrated(fn (Get $get) => $get('multiple_devices'))
                            ->visible(fn (Get $get) => $get('multiple_devices'))
                            ->tableColumns([
                                Column::make('deviceType.name')->label('Name'),
                                Column::make('brand.name')->label('Brand'),
                                Column::make('model'),
                                Column::make('color'),
                            ])
                            ->schema(function (Get $get) {
                                return RepairFormHelper::deviceForm($get);
                            }),
                    ]),
                Section::make('Invoice Details')
                    ->visible(fn ($get) => $get('add_items'))
                    ->columns(2)
                    ->columnSpan(2)
                    ->schema([
                        TextInput::make('invoice_number'),
                        DateTimePicker::make('invoice_date'),
                    ]),

            ]);
    }
}
