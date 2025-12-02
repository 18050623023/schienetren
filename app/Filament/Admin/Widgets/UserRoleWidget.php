<?php

namespace App\Filament\Admin\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class UserRoleWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $user = Auth::user();

        return [
            Stat::make('Role Anda', $user->getRoleNames()->implode(', '))
                ->description('Role user yang sedang login')
                ->color('primary')
        ];
    }
}
