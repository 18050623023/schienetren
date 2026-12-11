<?php

namespace App\Filament\Tenant\Resources\Users\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('User Information'))
                    ->schema([
                        TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->unique(ignorable: fn ($record) => $record),

                        Select::make('roles')
                            ->label('Roles')
                            ->relationship('roles', 'name')
                            ->multiple()
                            ->preload()
                            ->suffixAction(
                                Action::make('add_role')
                                    ->icon('heroicon-o-plus')
                                    ->url(route('filament.tenant.resources.roles.create'))
                                    ->openUrlInNewTab()
                                    ->tooltip(__('Add Role'))
                            ),

                        DateTimePicker::make('email_verified_at')
                            ->label('Email Verified At'),
                    ])
                    ->columns(2),

                Section::make(__('Password'))
                    ->schema([
                        TextInput::make('password')
                            ->password()
                            ->label('New Password')
                            ->minLength(8)
                            ->maxLength(255)
                            // only persist (dehydrate) when user fill the field
                            ->dehydrated(fn ($state) => filled($state))
                            // hash before saving
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)
                            ->confirmed(),

                        TextInput::make('password_confirmation')
                            ->password()
                            ->label('Confirm Password')
                            ->dehydrated(false),
                    ])
                    ->collapsed()
                    ->columns(2),

                // Section::make('Cabang')
                //     ->schema([
                //         Select::make('branch')
                //         ->label('Cabang')
                //         ->relationship('branch', 'name')
                //         ->preload(),
                //     ]),
            ]);
    }
}
