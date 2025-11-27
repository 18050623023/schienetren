<?php

namespace App\Filament\Admin\Resources\Roles\Schemas;

use App\Models\Permission;
use Filament\Facades\Filament;
// use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Str;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        // Fungsi untuk mendapatkan semua Resources yang terdaftar
        $resources = Filament::getResources();

        // Fungsi untuk mendapatkan semua Permissions standar CRUD
        $crudPermissions = ['viewAny', 'view', 'create', 'update', 'delete', 'forceDelete'];

        $permissionSchema = [];

        // Looping untuk membuat Fieldset Permissions per Resource
        foreach ($resources as $resourceClass) {
            $resourceName = static::getSanitizedResourceName($resourceClass);

            $options = [];
            foreach ($crudPermissions as $permission) {
                // Permission key yang digunakan oleh Spatie/Policy/Shield
                $key = strtolower($permission) . '_' . strtolower(Str::snake($resourceName));
                $options[$key] = Str::headline($permission);
            }

            $permissionSchema[] = Section::make(Str::headline($resourceName) . ' Permissions')
                ->schema([
                    CheckboxList::make('permissions_for_' . $resourceName)
                        // Relationship ke Spatie Permission
                        ->relationship('permissions', 'name')
                        ->options($options)
                        ->columns(2)
                ]);
        }

        // Anda juga bisa menambahkan Custom Permissions di sini, misalnya:
        $customPermissions = Permission::where('name', 'not like', '%\_%')->pluck('name', 'name')->toArray();
        if (!empty($customPermissions)) {
                $permissionSchema[] = Section::make('Custom Permissions')
                ->schema([
                    CheckboxList::make('custom_permissions')
                        ->relationship('permissions', 'name')
                        ->options($customPermissions)
                        ->columns(2)
                ]);
        }

        return  $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->columnSpan('full')
                    ,

                // --- BAGIAN UTAMA MANAJEMEN PERMISSION ---
                Section::make('Resource Permissions')
                    ->description('Pilih hak akses untuk Resources yang ada di panel admin.')
                    ->schema($permissionSchema)
                    ->columns(3)
                    ->columnSpan('full'),
            ]);


        // Original Code
        // return $schema
        //     ->components([
        //         TextInput::make('name')
        //             ->required()
        //             ->unique(ignoreRecord: true),

        //         Select::make('permissions')
        //             ->multiple()
        //             ->relationship('permissions', 'name')
        //             ->preload()
        //             ->label('Permissions')
        //     ]);
    }


    protected static function getSanitizedResourceName(string $resourceClass): string
    {
        // Mengambil nama Resource tanpa suffix 'Resource'
        return Str::of($resourceClass)
            ->classBasename()
            ->replaceLast('Resource', '')
            ->snake();
    }
}
