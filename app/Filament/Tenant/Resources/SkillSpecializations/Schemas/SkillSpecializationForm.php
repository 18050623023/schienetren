<?php

namespace App\Filament\Tenant\Resources\SkillSpecializations\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SkillSpecializationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Name')
                    ->required(),
            ]);
    }
}
