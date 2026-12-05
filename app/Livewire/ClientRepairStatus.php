<?php

namespace App\Livewire;

use App\Enums\RepairStatus;
use App\Http\Middleware\SetLocale;
use App\Models\Tenant\Repair;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Infolists\Concerns\InteractsWithInfolists;
use Filament\Infolists\Contracts\HasInfolists;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Vinkla\Hashids\Facades\Hashids;

#[Layout('components.layouts.app')]
class ClientRepairStatus extends Component implements HasActions, HasForms, HasInfolists
{
    use InteractsWithActions;
    use InteractsWithForms;
    use InteractsWithInfolists;

    public ?array $data = [];

    public ?Repair $repair = null;

    public bool $searched = false;

    public bool $hasValidToken = false;

    public function mount(): void
    {
        abort_unless(tenant_has_service_module(), 404);

        $token = request()->query('token');
        if ($token) {
            try {
                $decoded = Hashids::decode($token);
                if (! empty($decoded)) {
                    $repair = Repair::find($decoded[0]);
                    if ($repair) {
                        $this->data['code'] = $repair->code;
                        $this->hasValidToken = true;
                    } else {
                        Notification::make()
                            ->title(__('Data Not Found'))
                            ->body(__('Repair record not found or has been deleted.'))
                            ->danger()
                            ->send();
                    }
                } else {
                    Notification::make()
                        ->title(__('Invalid Token'))
                        ->body(__('The tracking link you used is invalid.'))
                        ->danger()
                        ->send();
                }
            } catch (\Exception $e) {
                Notification::make()
                    ->title(__('An Error Occurred'))
                    ->body(__('Failed to process your tracking link.'))
                    ->danger()
                    ->send();
            }
        }

        $this->form->fill($this->data);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('code')
                    ->label(__('Repair Code'))
                    ->required(fn () => ! $this->hasValidToken)
                    ->placeholder(__('Example: REP-12345'))
                    ->hidden(fn () => $this->hasValidToken),
                TextInput::make('phone')
                    ->label(__('Phone'))
                    ->required()
                    ->tel()
                    ->placeholder('8xxxxxxxxxx')
                    ->telRegex('/^8[1-9][0-9]{6,10}$/')
                    ->prefix('+62')
                    ->columnSpan(fn () => $this->hasValidToken ? 2 : 1),
            ])
            ->statePath('data');
    }

    public function search(): void
    {
        $data = $this->form->getState();
        $code = $this->hasValidToken ? $this->data['code'] : $data['code'];
        $phone = $data['phone'];

        $this->repair = Repair::with([
            'client',
            'branch',
            'repairInvoice',
            'repairDevices.deviceType',
            'repairDevices.brand',
            'repairDevices.repairPhotos',
            'repairDevices.repairItems.productVariant.product',
            'repairDevices.repairItems.repairItemWarranties.repairWarrantyClaims',
        ])
            ->whereRaw('LOWER(code) = ?', [strtolower($code)])
            ->whereHas('client', function ($query) use ($phone) {
                $query->where('phone', $phone)
                    ->orWhere('whatsapp', $phone);
            })
            ->first();

        $this->searched = true;
    }

    public function resetSearch(): void
    {
        $this->searched = false;
        $this->repair = null;
        $this->form->fill();
    }

    public function switchLocale(?string $locale = null): void
    {
        $target = SetLocale::normalizeLocale($locale)
            ?? SetLocale::nextLocale();

        if ($user = Auth::guard('tenant')->user()) {
            try {
                $user->forceFill(['locale' => $target])->save();
            } catch (\Throwable) {
                // Fall back to cookie sync if persistence fails.
            }
        }

        SetLocale::syncCookie($target);
        SetLocale::apply($target);
        $this->cachedSchemas = [];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->record($this->repair)
            ->components([
                Grid::make(3)
                    ->schema([
                        // Left Column
                        Grid::make(1)
                            ->columnSpan(['lg' => 2])
                            ->schema([
                                Section::make(__('Current Unit Status'))
                                    ->schema([
                                        TextEntry::make('status')
                                            ->label(__('Current Status'))
                                            ->badge(),
                                        TextEntry::make('updated_at')
                                            ->label(__('Last Updated Date'))
                                            ->date('d F Y'),
                                    ])->columns(2),

                                Section::make(__('Item & Service Warranty'))
                                    ->icon('heroicon-o-shield-check')
                                    ->visible(fn (?Repair $record): bool => self::hasDisplayableWarranty($record))
                                    ->schema([
                                        ViewEntry::make('warranty_countdown')
                                            ->view('livewire.client-repair-status.partials.warranty-countdown')
                                            ->hiddenLabel(),
                                    ]),

                                Section::make(__('Unit Service History'))
                                    ->icon('heroicon-o-clock')
                                    ->schema([
                                        ViewEntry::make('timeline')
                                            ->view('livewire.client-repair-status.partials.tracking-timeline')
                                            ->hiddenLabel(),
                                    ]),
                            ]),

                        // Right Column
                        Grid::make(1)
                            ->columnSpan(['lg' => 1])
                            ->schema([
                                Section::make(__('Owner & Unit Information'))
                                    ->icon('heroicon-o-computer-desktop')
                                    ->headerActions([
                                        Action::make('detailSpek')
                                            ->label(__('Specs'))
                                            ->icon('heroicon-o-cog-6-tooth')
                                            ->color('primary')
                                            ->modalHeading(__('Device Specifications'))
                                            ->modalContent(fn (Repair $record) => view('livewire.client-repair-status.partials.modal-spek', ['repair' => $record]))
                                            ->modalSubmitAction(false)
                                            ->modalCancelActionLabel(__('Close')),
                                        Action::make('fotoFisik')
                                            ->label(__('Photo'))
                                            ->icon('heroicon-o-camera')
                                            ->color('warning')
                                            ->modalHeading(__('Incoming Unit Photo Documentation'))
                                            ->modalContent(fn (Repair $record) => view('livewire.client-repair-status.partials.modal-foto', ['repair' => $record]))
                                            ->modalSubmitAction(false)
                                            ->modalCancelActionLabel(__('Close')),
                                    ])
                                    ->schema([
                                        TextEntry::make('client.name')
                                            ->label(__('Customer Name'))
                                            ->icon('heroicon-o-user')
                                            ->weight(FontWeight::Bold)
                                            ->color('primary'),

                                        TextEntry::make('device_info')
                                            ->label(__('Device Unit'))
                                            ->getStateUsing(function (Repair $record) {
                                                return $record->repairDevices->map(fn ($d) => trim($d->brand?->name.' '.$d->model))->implode(', ');
                                            }),

                                        TextEntry::make('notes')
                                            ->label(__('Initial Damage Complaint'))
                                            ->color('danger')
                                            ->weight(FontWeight::Bold),

                                        TextEntry::make('created_at')
                                            ->label(__('Check-in Date'))
                                            ->dateTime('d F Y H:i:s'),
                                    ]),

                                Section::make(__('Cost Breakdown Receipt'))
                                    ->icon('heroicon-o-document-text')
                                    ->schema([
                                        ViewEntry::make('invoice')
                                            ->view('livewire.client-repair-status.partials.cost-rincian')
                                            ->hiddenLabel(),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    public static function hasDisplayableWarranty(?Repair $repair): bool
    {
        if (! $repair) {
            return false;
        }

        $repair->loadMissing([
            'repairDevices.repairItems.productVariant.product',
            'repairDevices.repairItems.repairItemWarranties',
        ]);

        $isCanceledOrImpossible = in_array($repair->status, [
            RepairStatus::Cancel,
            RepairStatus::NotPossible,
        ], true);

        foreach ($repair->repairDevices as $device) {
            foreach ($device->repairItems as $item) {
                if ($item->repairItemWarranties->isNotEmpty()) {
                    return true;
                }

                if (! $isCanceledOrImpossible && ((int) ($item->productVariant?->product?->warranty_value ?? 0)) > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    public function render()
    {
        return view('livewire.client-repair-status.index');
    }
}
