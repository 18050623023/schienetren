<?php

namespace App\Filament\Tenant\Resources\Repairs\Tables;

use App\Enums\RepairDeviceStatus;
use App\Enums\RepairStatus;
use App\Filament\Tenant\Resources\Clients\Actions\ClientHistoryAction;
use App\Filament\Tenant\Resources\Repairs\Actions\MakePayment;
use App\Filament\Tenant\Resources\Repairs\Helpers\RepairFormLogic;
use App\Models\Tenant\Repair;
use App\Models\Tenant\RepairHandover;
use App\Models\Tenant\RepairItemWarranty;
use App\Models\Tenant\RepairTechnicianCommission;
use App\Models\Tenant\RepairWarrantyClaim;
use Carbon\Carbon;
use emmanpbarrameda\FilamentTakePictureField\Forms\Components\TakePicture;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Support\Exceptions\Halt;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Saade\FilamentAutograph\Forms\Components\Enums\DownloadableFormat;
use Saade\FilamentAutograph\Forms\Components\SignaturePad;
use Vinkla\Hashids\Facades\Hashids;

class RepairsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Code'),
                TextColumn::make('branch.name')
                    ->label('Branch')
                    ->visible(Auth::user()->hasRole(settingTenant('tenant_bypass_roles', []))),
                TextColumn::make('client.name')
                    ->label('Client')
                    ->action(ClientHistoryAction::make(Action::class, 'client_history_modal')),
                TextColumn::make('devices')
                    ->label('Devices')
                    ->state(function (Repair $record): array {
                        return $record->repairDevices->map(fn ($device) => trim($device->brand?->name.' '.$device->model))->filter()->toArray();
                    })
                    ->badge()
                    ->color(function (string $state): string {
                        $colors = ['primary', 'success', 'warning', 'danger', 'info', 'gray'];

                        return $colors[crc32($state) % count($colors)];
                    }),
                TextColumn::make('technicians')
                    ->label('Technicians')
                    ->state(function (Repair $record): array {
                        $techs = [];
                        foreach ($record->repairDevices as $device) {
                            foreach ($device->technicians as $tech) {
                                $name = $tech->employeeAssignment?->employee?->name ?? __('Unknown');
                                $firstName = explode(' ', trim($name ?: __('Unknown')))[0];
                                $role = ucfirst($tech->role);
                                $techs[] = "{$firstName} - {$role}";
                            }
                        }

                        return array_unique($techs);
                    }),
                TextColumn::make('receivedBy.name')->label('Received By'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('payment_status')
                    ->label('Payment')
                    ->state(function (Repair $record): string {
                        $invoice = $record->repairInvoice;
                        if (! $invoice || $invoice->grand_total == 0) {
                            return __('Not Calculated');
                        }
                        if ($invoice->status === 'refunded') {
                            return __('Refunded');
                        }
                        if ((float) $invoice->remaining_amount <= 0 && $invoice->grand_total > 0) {
                            return __('Paid');
                        }
                        if ((float) $invoice->paid_amount > 0) {
                            return __('Remaining Rp :amount', ['amount' => number_format($invoice->remaining_amount, 0, ',', '.')]);
                        }

                        return __('Unpaid (Rp :amount)', ['amount' => number_format($invoice->remaining_amount, 0, ',', '.')]);
                    })
                    ->badge()
                    ->color(function (Repair $record): string {
                        $invoice = $record->repairInvoice;
                        if (! $invoice || $invoice->grand_total == 0) {
                            return 'gray';
                        }
                        if ($invoice->status === 'refunded') {
                            return 'danger';
                        }
                        if ((float) $invoice->remaining_amount <= 0 && $invoice->grand_total > 0) {
                            return 'success';
                        }
                        if ((float) $invoice->paid_amount > 0) {
                            return 'warning';
                        }

                        return 'danger';
                    }),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('status')
                    ->options(RepairStatus::class)
                    ->label('Status'),
                // \Filament\Tables\Filters\SelectFilter::make('client_id')
                //     ->relationship('client', 'name')
                //     ->label('Klien')
                //     ->searchable(),
            ])
            ->recordActions([
                ActionGroup::make([
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                    ViewAction::make()
                        ->slideOver()
                        ->modalWidth('7xl')
                        ->mutateRecordDataUsing(function (array $data, Repair $record): array {
                            return RepairFormLogic::mutateDataBeforeFill($data, $record);
                        }),
                    EditAction::make()->slideOver()
                        ->modalWidth('7xl')

                        // DEBUGGING
                        ->hidden(fn (Repair $record) => $record->status === RepairStatus::Delivered || $record->status === RepairStatus::Cancel)
                        ->mutateRecordDataUsing(function (array $data, Repair $record): array {
                            return RepairFormLogic::mutateDataBeforeFill($data, $record);
                        })
                        // ->before(function (array $data, Repair $record) {
                        //     dd('before edit',$data);
                        //     // return \App\Filament\Tenant\Resources\Repairs\Helpers\RepairFormLogic::mutateDataBeforeSave($data, $record);
                        // })
                        ->after(function (array $data, Repair $record) {
                            // dd('after edit', $data);

                            RepairFormLogic::afterSave($data, $record);
                        }),

                    Action::make('viewCommissions')
                        ->label(__('View Commissions'))
                        ->icon('heroicon-o-banknotes')
                        ->color('success')
                        ->modalHeading(__('Technician Commissions'))
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel(__('Close'))
                        ->visible(fn () => Auth::user()->hasRole(settingTenant('tenant_bypass_roles', ['owner'])))
                        ->schema([
                            RepeatableEntry::make('commissions')
                                ->label('')
                                ->getStateUsing(function (Repair $record) {
                                    $data = RepairTechnicianCommission::whereHas('repairTechnician.repairDevice', function ($q) use ($record) {
                                        $q->where('repair_id', $record->id);
                                    })->with(['repairTechnician.employeeAssignment.employee.user', 'compensationComponent'])->get();

                                    // dd($record, $data);
                                    return $data;
                                })
                                ->schema([
                                    TextEntry::make('repairTechnician.employeeAssignment.employee.user.name')
                                        ->label('Technician'),
                                    TextEntry::make('compensationComponent.name')
                                        ->label('Commission Type'),
                                    TextEntry::make('notes')
                                        ->label('Notes'),
                                    TextEntry::make('amount')
                                        ->label('Amount')
                                        ->money('IDR', locale: 'id', decimalPlaces: 0),
                                ])
                                ->columns(4),
                        ]),

                    Action::make('viewWarranties')
                        ->label(__('View Warranties'))
                        ->icon('heroicon-o-shield-check')
                        ->color('info')
                        ->modalHeading(__('Item / Service Warranties'))
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel(__('Close'))
                        ->schema([
                            RepeatableEntry::make('warranties')
                                ->label('')
                                ->getStateUsing(function (Repair $record) {
                                    return RepairItemWarranty::whereHas('repairItem.repairDevice', function ($q) use ($record) {
                                        $q->where('repair_id', $record->id);
                                    })->with(['repairItem.productVariant.product'])->get();
                                })
                                ->schema([
                                    TextEntry::make('repairItem.productVariant.product.name')
                                        ->label('Product / Service'),
                                    TextEntry::make('repairItem.productVariant.name')
                                        ->label('Variant'),
                                    TextEntry::make('start_date')
                                        ->label('Start')
                                        ->date(),
                                    TextEntry::make('end_date')
                                        ->label('Expires')
                                        ->date(),
                                    TextEntry::make('end_date_cooldown')
                                        ->label('Remaining Time')
                                        ->state(fn ($record) => $record->end_date)
                                        ->since()
                                        ->badge()
                                        ->color(fn ($record) => $record->end_date && Carbon::parse($record->end_date)->isPast() ? 'danger' : 'success'),
                                    TextEntry::make('status')
                                        ->label('Status')
                                        ->badge()
                                        ->formatStateUsing(fn (string $state): string => match ($state) {
                                            'active' => __('Active'),
                                            'expired' => __('Expired'),
                                            'void' => __('Void'),
                                            default => ucfirst($state),
                                        })
                                        ->color(fn (string $state): string => match ($state) {
                                            'active' => 'success',
                                            'expired' => 'danger',
                                            'void' => 'danger',
                                            default => 'gray',
                                        }),
                                    Actions::make([
                                        Action::make('claimWarranty')
                                            ->label(__('Claim'))
                                            ->icon('heroicon-o-wrench-screwdriver')
                                            ->color('warning')
                                            ->modalHeading(__('Warranty Claim Form'))
                                            ->schema([
                                                Textarea::make('problems')
                                                    ->label('Complaint / Issue')
                                                    ->required(),
                                            ])
                                            ->visible(function (RepairItemWarranty $record) {
                                                return $record->status === 'active'
                                                    && $record->end_date
                                                    && Carbon::parse($record->end_date)->isFuture()
                                                    && ! $record->repairWarrantyClaims()->whereIn('status', ['pending', 'in_progress'])->exists();
                                            })
                                            ->action(function (array $data, RepairItemWarranty $record) {
                                                $warranty = $record->load('repairItem.repairDevice.technicians.employeeAssignment.employee');
                                                $originalUserId = $warranty->repairItem?->repairDevice?->technicians?->first()?->employeeAssignment?->employee?->user_id ?? Auth::id();

                                                RepairWarrantyClaim::updateOrCreate([
                                                    'repair_item_warranty_id' => $record->id,
                                                    'status' => 'pending',
                                                ], [
                                                    'claim_date' => now(),
                                                    'problems' => $data['problems'],
                                                    'handled_by' => $originalUserId,
                                                ]);

                                                Notification::make()
                                                    ->title(__('Warranty Claim Submitted Successfully'))
                                                    ->success()
                                                    ->send();
                                            }),
                                    ]),
                                ])
                                ->columns(7),
                        ])
                        ->visible(function (Repair $record) {
                            return RepairItemWarranty::whereHas('repairItem.repairDevice', function ($q) use ($record) {
                                $q->where('repair_id', $record->id);
                            })->exists();
                        }),

                    Action::make('whatsapp')
                        ->label(__('Send WhatsApp'))
                        ->icon('heroicon-o-chat-bubble-left-ellipsis')
                        ->color('success')
                        ->visible(fn (Repair $record): bool => ! empty($record->client?->whatsapp ?? $record->client?->phone))
                        ->url(function (Repair $record) {
                            // Ambil nomor WA atau Phone
                            $phone = $record->client->whatsapp ?? $record->client->phone;

                            // Bersihkan karakter selain angka
                            $phone = preg_replace('/[^0-9]/', '', (string) $phone);

                            // Ubah awalan 0 menjadi 62
                            if (str_starts_with($phone, '0')) {
                                $phone = '62'.substr($phone, 1);
                            }

                            $token = Hashids::encode($record->id);
                            $url = route('client.repair.status', ['token' => $token]);
                            $deviceNames = $record->repairDevices->map(fn ($d) => trim($d->brand?->name.' '.$d->model))->implode(', ');
                            $deviceNames = $deviceNames ?: __('Device'); // Fallback jika tidak ada device

                            $params = [
                                'name' => $record->client->name,
                                'devices' => $deviceNames,
                                'code' => $record->code,
                                'url' => $url,
                            ];

                            // Template Pesan berdasarkan Status
                            $message = match ($record->status?->value) {
                                'pending' => __("Hello :name,\n\nYour device *:devices* has been received with ticket number *:code*.\n\nYou can track the repair status via the following link:\n:url\n\n_(Use this ticket number and phone number to log in)_", $params),

                                'in_progress' => __("Hello :name,\n\nYour device *:devices* (Ticket: *:code*) is currently being worked on by our technicians.\n\nTrack the progress at:\n:url", $params),

                                'completed' => __("Hello :name,\n\nGood news! Your device *:devices* (Ticket: *:code*) has been repaired and is ready for pickup.\n\nCheck the receipt and details at:\n:url", $params),

                                default => __("Hello :name,\n\nHere is an update on the repair of your device *:devices* (Ticket: *:code*).\n\nCheck the status details at:\n:url", $params),
                            };

                            return "https://wa.me/{$phone}?text=".urlencode($message);
                        })
                        ->openUrlInNewTab(),

                    Action::make('print')
                        ->label(__('Print Receipt'))
                        ->icon('heroicon-o-printer')
                        ->color('info')
                        ->url(fn (Repair $record) => route('tenant.repairs.print', $record))
                        ->openUrlInNewTab(),

                    MakePayment::configure(Action::make('payment')),

                    Action::make('mark_as_delivered')
                        ->label(__('Hand Over Device'))
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->modalHeading(__('Hand Over Device to Customer'))
                        ->modalDescription(__('Make sure the device has been handed over and received in good condition by the customer. You may add a pickup proof photo (optional).'))
                        ->visible(fn (Repair $record) => $record->status === RepairStatus::ReadyToPickup)
                        ->mountUsing(function ($form, Repair $record) {
                            $invoice = $record->repairInvoice;
                            if ($invoice && $invoice->remaining_amount > 0) {
                                Notification::make()
                                    ->title(__('Cannot Hand Over (Unpaid)'))
                                    ->body(__('The customer still has a remaining balance of Rp :amount', ['amount' => number_format($invoice->remaining_amount, 0, ',', '.')]))
                                    ->danger()
                                    ->send();
                                throw new Halt;
                            }
                            $form->fill();
                        })
                        ->schema([
                            TextInput::make('recipient_name')
                                ->label('Recipient Name')
                                ->required()
                                // ->datalist(fn() => \App\Models\Tenant\Client::pluck('name')->filter()->unique()->values()->toArray())
                                ->datalist(fn (Repair $record) => [$record->client->name]),

                            TakePicture::make('invoice_photo')
                                ->label('Handover / Pickup Proof Photo')
                                // ->multiple([
                                //     ['key' => 'main', 'label' => 'Main Picture'],
                                //     ['key' => 'front', 'label' => 'Front Picture'],
                                //     ['key' => 'left', 'label' => 'Left Side Picture'],
                                //     ['key' => 'right', 'label' => 'Right Side Picture'],
                                //     ['key' => 'back', 'label' => 'Back Picture'],
                                // ])
                                ->disk('')
                                // ->disk('public')
                                ->directory('images/repair_photos/temp'),

                            SignaturePad::make('signature')
                                ->label('Sign here')
                                ->dotSize(2.0)
                                ->filename('autograph')             // Filename of the downloaded file (defaults to 'signature')
                                ->downloadable()                    // Allow download of the signature (defaults to false)
                                ->downloadableFormats([             // Available formats for download (defaults to all)
                                    DownloadableFormat::PNG,
                                    DownloadableFormat::JPG,
                                    DownloadableFormat::SVG,
                                ])
                                ->downloadActionDropdownPlacement('center-end')     // Dropdown placement of the download action (defaults to 'bottom-end')
                                ->confirmable(),

                            // ->lineMinWidth(0.5)
                            // ->lineMaxWidth(2.5)
                            // ->throttle(16)
                            // ->minDistance(5)
                            // ->velocityFilterWeight(0.7)
                        ])
                        ->action(function (array $data, Repair $record) {
                            // dd($data);
                            if (! empty($data['invoice_photo'])) {
                                RepairFormLogic::processInvoicePhoto($data['invoice_photo'], $record, 'pickup');
                            }

                            if (! empty($data['signature'])) {
                                RepairHandover::updateOrCreate(
                                    [
                                        'repair_id' => $record->id,
                                        'type' => 'pickup',
                                    ],
                                    [
                                        'recipient_name' => $data['recipient_name'],
                                        'signature' => $data['signature'],
                                    ]
                                );
                            }

                            $record->repairDevices()->update([
                                'status' => RepairDeviceStatus::Done,
                            ]);

                            $record->update([
                                'status' => RepairStatus::Delivered,
                                'delivered_at' => now(),
                            ]);

                            Notification::make()
                                ->title(__('Success'))
                                ->body(__('Repair status has been updated to Delivered.'))
                                ->success()
                                ->send();
                        }),

                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
