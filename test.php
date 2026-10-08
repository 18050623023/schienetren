<?php
require 'vendor/autoload.php';
$r = Filament\Forms\Components\Repeater::make('test')
    ->relationship('test')
    ->loadStateFromRelationshipsUsing(function ($component, $state) {
        $component->state($state);
    });
echo 'success';
