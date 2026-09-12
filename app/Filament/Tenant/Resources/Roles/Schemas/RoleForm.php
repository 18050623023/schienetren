<?php

namespace App\Filament\Tenant\Resources\Roles\Schemas;

use App\Models\Tenant\Permission;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Components\Section;
use ReflectionClass;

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

                Section::make('Permissions')
                    ->description('Pilih permission berdasarkan resource.')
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
        $service = app(\App\Services\PermissionService::class);
        return $service->getDynamicPermissionSchema('tenant', \App\Models\Tenant\Permission::class);
    }
}
