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

        $panel = Filament::getPanel("tenant");
        $resources = $panel->getResources();

        // dd($resources);
        $sections = [];

        foreach ($resources as $resource) {

            $model = null;
            if (method_exists($resource, 'getModel')) {
                $model = $resource::getModel();
            } else {
                try {
                    $reflection = new ReflectionClass($resource);
                    $model = $reflection->getStaticPropertyValue('model');
                } catch (\ReflectionException $e) {
                    continue;
                }
            }

            $modelName = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', class_basename($model)));
            // dd($model);

            // ambil semua permission terkait resource ini
            $permissions = Permission::query()
                ->where('name', 'like', "%:$modelName")
                ->pluck('name', 'name')
                ->toArray();

            // dd($permissions);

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
                ->collapsible()
                ->collapsed();
        }
        return $sections;
    }
}
