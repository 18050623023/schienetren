<?php

namespace App\Filament\Tenant\Resources\Repairs\Pages;

use App\Enums\RepairStatus;
use App\Filament\Tenant\Resources\Repairs\Helpers\RepairFormLogic;
use App\Filament\Tenant\Resources\Repairs\Pages\Concerns\HandlesRepairItemSelection;
use App\Filament\Tenant\Resources\Repairs\RepairResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Vinkla\Hashids\Facades\Hashids;

class ListRepairs extends ListRecords
{
    use HandlesRepairItemSelection;

    public $repair;

    protected $queryString = [
        'repair' => ['except' => ''],
    ];

    public function mount(): void
    {
        parent::mount();

        if ($this->repair) {
            $decoded = Hashids::decode($this->repair);
            if (! empty($decoded)) {
                $id = (string) $decoded[0];
                $this->defaultTableAction = 'edit';
                $this->defaultTableActionRecord = $id;
            }
        }
    }

    protected static string $resource = RepairResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->slideOver()
                ->modalWidth('7xl')
                ->mutateFormDataUsing(function (array $data): array {
                    return RepairFormLogic::mutateDataBeforeCreate($data);
                })
                ->after(function ($record, array $data) {
                    RepairFormLogic::afterSave($data, $record);
                }),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('All'))
                ->modifyQueryUsing(fn (Builder $query) => $query),
            'incoming' => Tab::make(__('Incoming'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', '=', RepairStatus::Incoming->value)),
            'checking' => Tab::make(__('Checking'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', '=', RepairStatus::Checking->value)),
            'waiting_confirmation' => Tab::make(__('Waiting Confirmation'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', '=', RepairStatus::WaitingConfirmation->value)),
            'in_service' => Tab::make(__('In Service'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', '=', RepairStatus::InService->value)),
            'partially_done' => Tab::make(__('Partially Done'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', '=', RepairStatus::PartialyDone->value)),
            'ready_to_pickup' => Tab::make(__('Ready for Pickup'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', '=', RepairStatus::ReadyToPickup->value)),
            'delivered' => Tab::make(__('Delivered'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', '=', RepairStatus::Delivered->value)),
        ];
    }
}
