<?php

namespace App\Filament\Search\Contracts;

use Filament\Schemas\Schema;

interface HasSearchableConfigurationSchema
{
    public function form(Schema $schema): Schema;
}
