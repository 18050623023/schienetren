<?php

namespace App\Filament\Tenant\Resources\HrPayrolls\Tables;

use App\Models\Tenant\HrPayroll;
use App\Models\Tenant\PaymentMethod;
use App\Services\PayrollCalculationService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class HrPayrollsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('period', 'desc')
            ->columns([
                TextColumn::make('period')
                    ->label('Period')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('employee.user.name')
                    ->label('Employee')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('branch.name')
                    ->label('Branch')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('basic_salary')
                    ->label('Basic Salary')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),

                TextColumn::make('total_allowance')
                    ->label('Allowances & Commissions')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),

                TextColumn::make('total_deduction')
                    ->label('Deductions')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),

                TextColumn::make('net_salary')
                    ->label('Net Salary')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->weight('bold')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'draft' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'paid' => __('Paid'),
                        'draft' => __('Draft'),
                        default => $state,
                    })
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('branch_id')
                    ->label('Branch')
                    ->relationship('branch', 'name'),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => __('Draft'),
                        'paid' => __('Paid'),
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),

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
                                ->body(__('Payslip status has been updated to Paid and cash expense has been recorded.'))
                                ->success()
                                ->send();
                        }),

                    Action::make('recalculate')
                        ->label(__('Recalculate'))
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->color('gray')
                        ->visible(fn (HrPayroll $record) => $record->status === 'draft')
                        ->requiresConfirmation()
                        ->action(function (HrPayroll $record) {
                            app(PayrollCalculationService::class)->calculatePayroll(
                                $record->employee_id,
                                $record->period,
                                $record->branch_id
                            );

                            Notification::make()
                                ->title(__('Payroll Calculation Updated'))
                                ->body(__('Component data and service commissions have been recalculated from the latest records.'))
                                ->success()
                                ->send();
                        }),

                    DeleteAction::make()
                        ->visible(fn (HrPayroll $record) => $record->status === 'draft'),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulkPay')
                        ->label(__('Pay Selected Payslips'))
                        ->icon(Heroicon::OutlinedBanknotes)
                        ->color('success')
                        ->requiresConfirmation()
                        ->schema([
                            Select::make('payment_method_id')
                                ->label('Cash/Bank Payment Method')
                                ->options(PaymentMethod::pluck('name', 'id'))
                                ->required()
                                ->searchable()
                                ->preload(),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $count = DB::transaction(function () use ($records, $data) {
                                $c = 0;
                                foreach ($records as $record) {
                                    $locked = HrPayroll::where('id', $record->id)->lockForUpdate()->first();
                                    if ($locked && $locked->status === 'draft') {
                                        $locked->update([
                                            'status' => 'paid',
                                            'payment_method_id' => $data['payment_method_id'],
                                        ]);
                                        $c++;
                                    }
                                }

                                return $c;
                            });

                            Notification::make()
                                ->title(__('Salary Paid Successfully'))
                                ->body(__('Successfully paid :count payslip(s) and recorded to Finance.', ['count' => $count]))
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
