<?php

namespace App\Filament\Tenant\Resources\LeaveRequests\Tables;

use App\Filament\Tenant\Resources\LeaveRequests\Action\LeaveRequestActionStatus;
use App\Models\Tenant\LeaveRequest;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class LeaveRequestsTable
{
    public static function configure(Table $table): Table
    {
        $user = Auth::user();

        return $table
            ->columns([
                TextColumn::make('employee.user.name')
                    ->label('Employee')
                    ->visible(fn () => Auth::user()->hasRole(settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin'])))
                    ->searchable(),
                TextColumn::make('leaveType.name')
                    ->label('Leave Type')
                    ->searchable(),
                TextColumn::make('total_days')
                    ->label('Total Days')
                    ->searchable(),
                TextColumn::make('start_date')
                    ->label('Start Date')
                    ->searchable(),
                TextColumn::make('end_date')
                    ->label('End Date')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->searchable()
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'approved' => __('Approved'),
                        'rejected' => __('Rejected'),
                        'pending' => __('Pending'),
                        default => (string) $state,
                    })
                    ->colors([
                        'success' => 'approved',
                        'error' => 'rejected',
                        'warning' => 'pending',
                    ]),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('approve')
                        ->label(__('Approve'))
                        ->visible(fn ($record) => $user?->can('approve', $record) && $record->status === 'pending')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(
                            fn (LeaveRequest $record) => LeaveRequestActionStatus::approveAction($record)
                        ),
                    Action::make('reject')
                        ->label(__('Reject'))
                        ->visible(fn ($record) => $user?->can('approve', $record) && $record->status === 'pending')
                        ->icon('heroicon-o-x-circle')
                        ->color('error')
                        ->schema([
                            Textarea::make('note')
                                ->label('Rejection Reason')
                                ->required()
                                ->rows(4)
                                ->maxLength(500),
                        ])
                        ->modalHeading(__('Reject Leave Request'))
                        ->modalDescription(__('Enter the reason for rejection.'))
                        ->modalSubmitActionLabel(__('Reject'))
                        ->action(function ($record, array $data) {
                            $record->update([
                                'status' => 'rejected',
                                'rejected_by' => Auth::id(),
                                'rejected_at' => now(),
                                'notes' => $data['note'],
                            ]);
                        }),
                    ViewAction::make(),
                    EditAction::make()
                        ->visible(fn ($record) => $record->status === 'pending' || $user->hasRole(settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']))),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
