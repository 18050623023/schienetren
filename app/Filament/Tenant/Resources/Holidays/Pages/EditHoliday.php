<?php

namespace App\Filament\Tenant\Resources\Holidays\Pages;

use App\Filament\Tenant\Resources\Holidays\HolidayResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditHoliday extends EditRecord
{
    protected static string $resource = HolidayResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['repeat'] = $this->record->holidayTemplate->repeat ?? 'one_time';
        $data['month'] = $this->record->holidayTemplate->month ?? null;
        $data['day'] = $this->record->holidayTemplate->day ?? null;

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // dd($data);
        // one time -> langsung ke holidays
        if ($data['repeat'] === 'one_time') {

            $record->update($data);

            return $record;

        }

        $template = $record->holidayTemplate;

        if (! $template) {
            return $record;
        }

        $template->update([
            'name' => $data['name'],
            'repeat' => $data['repeat'],
            'month' => $data['month'] ?? null,
            'day' => $data['day'] ?? null,
            'type' => $data['type'],
            'branch_id' => $data['branch_id'] ?? null,
            'is_active' => $data['is_active'],
        ]);

        return $record;
    }
}
