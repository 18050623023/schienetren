<?php

namespace App\Filament\Admin\Resources\Roles\Schemas;

use App\Services\PermissionService;
// use Filament\Forms\Components\Section;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                TextInput::make('name')
                    ->label('Role Name')
                    ->columnSpanFull()
                    ->required(),

                Section::make(__('Permissions'))
                    ->description(__('Select permissions by resource.'))
                    // ->columnSpanFull()
                    ->schema(self::getDynamicPermissionSchema())
                    ->columns(2)
                    ->columnSpanFull()
                    ->collapsible(),

            ]);

    }

    /**
     * Generate CheckboxList per Filament Resource
     */
    private static function getDynamicPermissionSchema(): array
    {
        $service = app(PermissionService::class);

        return $service->getDynamicPermissionSchema('admin', \Spatie\Permission\Models\Permission::class);
    }
}
