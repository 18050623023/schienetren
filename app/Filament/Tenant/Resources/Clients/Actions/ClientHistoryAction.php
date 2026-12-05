<?php

namespace App\Filament\Tenant\Resources\Clients\Actions;

use App\Filament\Tenant\Resources\Repairs\RepairResource;
use App\Models\Tenant\Client;
use App\Models\Tenant\Repair;
use App\Models\Tenant\RepairDevice;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Illuminate\Database\Eloquent\Model;
use Vinkla\Hashids\Facades\Hashids;

class ClientHistoryAction
{
    /**
     * Create a reusable History Reparasi action.
     *
     * @param  string  $actionClass  The class of the action to instantiate (e.g. \Filament\Tables\Actions\Action::class or \Filament\Infolists\Components\Actions\Action::class)
     * @param  string  $name  The name of the action (default 'history')
     * @return mixed
     */
    public static function make(string $actionClass, string $name = 'history')
    {
        return $actionClass::make($name)
            ->label(__('Repair History'))
            ->icon('heroicon-m-clock')
            ->modalHeading(__('Client Repair History'))
            ->modalWidth('5xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('Close'))
            ->infolist([
                RepeatableEntry::make('client_repairs')
                    ->label('Repair List')
                    ->state(function (?Model $record) {
                        if (! $record) {
                            return [];
                        }

                        $client = null;
                        if ($record instanceof Client) {
                            $client = $record;
                        } elseif ($record instanceof Repair) {
                            $client = $record->client;
                        } elseif ($record instanceof RepairDevice) {
                            $client = $record->repair?->client;
                        }

                        if ($client) {
                            // Mengambil semua repair milik client tersebut beserta relasi devices-nya
                            return $client->repair()->with('repairDevices.brand')->orderBy('created_at', 'desc')->get();
                        }

                        return [];
                    })
                    ->schema([
                        Grid::make(4)->schema([
                            TextEntry::make('code')->label('Repair Code'),
                            TextEntry::make('status')->label('Status')->badge(),
                            TextEntry::make('created_at')->label('Entry Date')->date(),
                            Actions::make([
                                Action::make('detail')
                                    ->label(__('View Details'))
                                    ->icon('heroicon-m-eye')
                                    ->button()
                                    ->url(fn (Repair $record) => RepairResource::getUrl('index').'?repair='.Hashids::encode($record->id)),
                            ]),
                        ]),
                        RepeatableEntry::make('repairDevices')
                            ->label('Device / Issue')
                            ->schema([
                                Grid::make(4)->schema([
                                    TextEntry::make('brand.name')->label('Brand'),
                                    TextEntry::make('model')->label('Model'),
                                    TextEntry::make('color')->label('Color'),
                                    TextEntry::make('problems')->label('Problems')->limit(50),
                                ]),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
