<?php

namespace App\Filament\Tenant\Resources\CustomerReceivables\Tables;

use App\Filament\Tenant\Resources\Repairs\RepairResource;
use App\Models\Tenant\PaymentMethod;
use App\Models\Tenant\RepairInvoice;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerReceivablesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Invoice No.')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('repair.code')
                    ->label('Ticket No.')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('client_name')
                    ->label('Customer')
                    ->state(fn (RepairInvoice $record): string => $record->repair?->client?->name ?? $record->repair?->customer_name ?? __('Walk-in Customer')
                    )
                    ->searchable(query: function ($query, string $search) {
                        $query->whereHas('repair', function ($q) use ($search) {
                            $q->where('customer_name', 'like', "%{$search}%")
                                ->orWhereHas('client', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
                        });
                    }),

                TextColumn::make('client_phone')
                    ->label('Contact / WA')
                    ->state(fn (RepairInvoice $record): string => $record->repair?->client?->phone ?? $record->repair?->customer_phone ?? '-'
                    )
                    ->copyable(),

                TextColumn::make('repair.branch.name')
                    ->label('Branch')
                    ->sortable(),

                TextColumn::make('due_date')
                    ->label('Due Date')
                    ->date('d M Y')
                    ->sortable()
                    ->badge()
                    ->color(fn ($state): string => $state && Carbon::parse($state)->endOfDay()->isPast() ? 'danger' : 'gray'
                    ),

                TextColumn::make('grand_total')
                    ->label('Total Bill')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),

                TextColumn::make('paid_amount')
                    ->label('Paid Amount')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('remaining_amount')
                    ->label('Remaining Receivable')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->badge()
                    ->color('danger')
                    ->weight('bold')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'partially_paid' => 'info',
                        'unpaid' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'partially_paid' => __('Installment (Partial)'),
                        'unpaid' => __('Unpaid'),
                        default => $state,
                    }),
            ])
            ->defaultSort('due_date', 'asc')
            ->filters([
                SelectFilter::make('branch_id')
                    ->label('Branch')
                    ->relationship('repair.branch', 'name'),
            ])
            ->recordActions([
                ActionGroup::make([
                    // 1. Aksi Bayar / Pelunasan Piutang Idempotent
                    Action::make('pay_receivable')
                        ->label(fn (): string => __('Pay / Installment'))
                        ->icon('heroicon-o-banknotes')
                        ->color('success')
                        ->modalHeading(fn (): string => __('Service Receivable Payment'))
                        ->modalDescription(fn (RepairInvoice $record): string => __('Invoice: :invoice | Ticket: :ticket', [
                            'invoice' => $record->invoice_number,
                            'ticket' => $record->repair?->code ?? '-',
                        ])
                        )
                        ->modalWidth('md')
                        ->fillForm(function (RepairInvoice $record): array {
                            $prefix = rtrim(settingTenant('pay_repair_prefix', 'PAY'), '-');

                            return [
                                'remaining_info' => 'Rp '.number_format($record->remaining_amount, 0, ',', '.'),
                                'payment_amount' => $record->remaining_amount,
                                'payment_date' => now()->toDateString(),
                                'payment_method_id' => PaymentMethod::first()?->id ?? 1,
                                'reference_number' => "{$prefix}-INV-{$record->id}-".date('YmdHis').'-'.Str::random(4),
                                'notes' => '',
                            ];
                        })
                        ->form([
                            TextInput::make('remaining_info')
                                ->label('Current Remaining Receivable')
                                ->disabled()
                                ->dehydrated(false),

                            TextInput::make('payment_amount')
                                ->label('Payment Amount')
                                ->prefix('Rp')
                                ->numeric()
                                ->required()
                                ->minValue(1)
                                ->helperText(fn (): string => __('Enter the amount paid by the customer.')),

                            DatePicker::make('payment_date')
                                ->label('Payment Date')
                                ->default(now())
                                ->required(),

                            Select::make('payment_method_id')
                                ->label('Payment Method')
                                ->options(fn () => PaymentMethod::pluck('name', 'id'))
                                ->required(),

                            Textarea::make('notes')
                                ->label('Notes')
                                ->placeholder(fn (): string => __('Example: Settlement upon device pickup'))
                                ->rows(2),

                            Hidden::make('reference_number'),
                        ])
                        ->action(function (array $data, RepairInvoice $record) {
                            $payAmount = (float) ($data['payment_amount'] ?? 0);

                            if ($payAmount <= 0) {
                                Notification::make()->title(__('Payment amount must be greater than 0'))->danger()->send();
                                throw new Halt;
                            }

                            DB::transaction(function () use ($record, $data, $payAmount) {
                                // A. Pessimistic Lock pada baris invoice
                                $invoice = RepairInvoice::where('id', $record->id)->lockForUpdate()->first();
                                if (! $invoice) {
                                    Notification::make()->title(__('Invoice data not found'))->danger()->send();
                                    throw new Halt;
                                }

                                // B. Overpayment Guard
                                if ($payAmount > $invoice->remaining_amount) {
                                    Notification::make()
                                        ->title(__('Payment Exceeds Remaining Receivable'))
                                        ->body(__('Current remaining receivable: Rp :amount', ['amount' => number_format($invoice->remaining_amount, 0, ',', '.')]))
                                        ->danger()
                                        ->send();
                                    throw new Halt;
                                }

                                // C. Idempotency Key
                                $prefix = rtrim(settingTenant('pay_repair_prefix', 'PAY'), '-');
                                $refNumber = $data['reference_number'] ?? ("{$prefix}-INV-{$invoice->id}-".date('YmdHis').'-'.Str::random(4));

                                // D. Deduplication Guard: firstOrCreate pada repairPayments
                                $payment = $invoice->repairPayments()->firstOrCreate(
                                    [
                                        'reference_number' => $refNumber,
                                    ],
                                    [
                                        'payment_method_id' => $data['payment_method_id'],
                                        'amount' => $payAmount,
                                        'payment_date' => $data['payment_date'],
                                        'notes' => $data['notes'] ?? null,
                                        'created_by' => Auth::id(),
                                    ]
                                );

                                // E. Sinkronkan total dan sisa tagihan via observer / recalculateTotals
                                $invoice->recalculateTotals();
                            });

                            Notification::make()
                                ->title(__('Receivable Payment Recorded Successfully'))
                                ->body(__('Payment of Rp :amount has been recorded.', ['amount' => number_format($payAmount, 0, ',', '.')]))
                                ->success()
                                ->send();
                        }),

                    // 2. Aksi Kirim Pengingat Tagihan via WhatsApp
                    Action::make('whatsapp_reminder')
                        ->label(fn (): string => __('Send WhatsApp'))
                        ->icon('heroicon-o-chat-bubble-left-ellipsis')
                        ->color('success')
                        ->url(function (RepairInvoice $record): ?string {
                            $phone = $record->repair?->client?->phone ?? $record->repair?->customer_phone ?? '';
                            $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
                            if (str_starts_with($cleanPhone, '0')) {
                                $cleanPhone = '62'.substr($cleanPhone, 1);
                            }
                            if (empty($cleanPhone)) {
                                return null;
                            }

                            $clientName = $record->repair?->client?->name ?? $record->repair?->customer_name ?? __('Customer');
                            $amount = number_format($record->remaining_amount, 0, ',', '.');
                            $dueDate = $record->due_date ? Carbon::parse($record->due_date)->translatedFormat('d F Y') : '-';
                            $brandName = settingTenant('brand_name', 'Schienetren');

                            $defaultTemplate = "Halo Kak {customer_name},\n\nKami menginformasikan bahwa tagihan servis Anda di {brand_name} (Tiket: {ticket_code}) memiliki sisa piutang sebesar *Rp {amount}* dengan tanggal jatuh tempo *{due_date}*.\n\nMohon konfirmasi atau pelunasan saat pengambilan unit. Terima kasih!";
                            $template = settingTenant('repair_whatsapp_reminder_template', $defaultTemplate) ?: $defaultTemplate;

                            $msg = str_replace(
                                ['{customer_name}', '{brand_name}', '{ticket_code}', '{amount}', '{due_date}'],
                                [$clientName, $brandName, $record->repair?->code ?? '-', $amount, $dueDate],
                                $template
                            );

                            return "https://wa.me/{$cleanPhone}?text=".rawurlencode($msg);
                        })
                        ->openUrlInNewTab()
                        ->visible(fn (RepairInvoice $record): bool => ! empty($record->repair?->client?->phone ?? $record->repair?->customer_phone)
                        ),

                    // 3. Aksi Lihat Detail Reparasi
                    Action::make('view_repair')
                        ->label(fn (): string => __('View Ticket'))
                        ->icon('heroicon-o-eye')
                        ->color('gray')
                        ->url(fn (RepairInvoice $record): ?string => $record->repair?->code ? (RepairResource::getUrl('index').'?tableSearch='.urlencode($record->repair->code)) : null
                        )
                        ->visible(fn (RepairInvoice $record): bool => (bool) $record->repair_id),
                ]),
            ]);
    }
}
