<?php

namespace App\Filament\Admin\Resources\Roles\Schemas;

use App\Models\Permission;
use App\Models\Role;
use Filament\Facades\Filament;
// use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Str;
use Termwind\Components\Raw;
use Livewire\Component as Livewire;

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
        $resources = Filament::getResources();

        $sections = [];

        foreach ($resources as $resource) {

            // pastikan resource memang punya model
            if (! method_exists($resource, 'getModel')) {
                continue;
            }

            $model = $resource::getModel();
            $modelName = strtolower(class_basename($model));

            // ambil semua permission terkait resource ini
            $permissions = Permission::query()
                ->where('name', 'like', "%:$modelName")
                ->pluck('name', 'name')
                ->toArray();

            if (empty($permissions)) {
                continue;
            }

            $sections[] = Section::make(class_basename($resource))
                ->schema([
                    CheckboxList::make("permissions.$modelName")
                        ->options($permissions)
                        ->columns(2)
                        ->bulkToggleable(),
                ])
                ->collapsible();
        }

        return $sections;
    }
}
