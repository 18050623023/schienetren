<?php

namespace App\Filament\Portal\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use UnitEnum;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class PortalDashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;
    protected static ?string $title = 'Portal Customer';

    public function getTitle(): string|Htmlable
    {
        return 'Selamat Datang, ' . Auth::user()->name;
    }
}
