<?php

namespace App\Filament\Tenant\Pages;

use App\Filament\Forms\Components\TakePicture;
use App\Models\Tenant\Employee;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class AttendancePage extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.tenant.pages.attendance-page';

    public ?array $data = [];

    // public function getHeading(): string
    // {
    //     return 'Attendance Report';
    // }


    protected function getViteTheme(): ?string
    {
        return 'resources/css/app.css';
    }

    public function mount(): void
    {

        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TakePicture::make('photo')

            ])
            ->statePath('data');
    }
}
