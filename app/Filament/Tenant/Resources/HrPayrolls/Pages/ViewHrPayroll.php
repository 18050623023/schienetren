<?php

namespace App\Filament\Tenant\Resources\HrPayrolls\Pages;

use App\Filament\Tenant\Resources\HrPayrolls\HrPayrollResource;
use App\Models\Tenant\HrPayroll;
use App\Models\Tenant\PaymentMethod;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class ViewHrPayroll extends ViewRecord
{
    protected static string $resource = HrPayrollResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pay')
                ->label(__('Pay Salary'))
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('success')
                ->modalHeading(__('Confirm Salary Payment'))
                ->visible(fn (HrPayroll $record) => $record->status === 'draft')
                ->schema([
                    Select::make('payment_method_id')
                        ->label('Cash/Bank Payment Method')
                        ->options(PaymentMethod::pluck('name', 'id'))
                        ->required()
                        ->searchable()
                        ->preload(),
                ])
                ->action(function (HrPayroll $record, array $data) {
                    DB::transaction(function () use ($record, $data) {
                        $locked = HrPayroll::where('id', $record->id)->lockForUpdate()->first();
                        if (! $locked || $locked->status !== 'draft') {
                            return;
                        }

                        $locked->update([
                            'status' => 'paid',
                            'payment_method_id' => $data['payment_method_id'],
                        ]);
                    });

                    Notification::make()
                        ->title(__('Salary Paid Successfully'))
                        ->body(__('Payslip status has been updated to Paid and cash expense has been recorded to Finance.'))
                        ->success()
                        ->send();
                }),

            EditAction::make()
                ->visible(fn (HrPayroll $record) => $record->status === 'draft'),
        ];
    }
}
