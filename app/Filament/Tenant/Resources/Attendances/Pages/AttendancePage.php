<?php

namespace App\Filament\Tenant\Resources\Attendances\Pages;

use App\Filament\Tenant\Resources\Attendances\AttendanceResource;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;

class AttendancePage extends Page
{
    use InteractsWithRecord;

    protected static string $resource = AttendanceResource::class;

    protected string $view = 'filament.tenant.resources.attendances.pages.attendance-page';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }
}
