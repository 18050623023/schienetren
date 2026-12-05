<?php

namespace App\Filament\Tenant\Pages\Attendance;

use App\Filament\Tenant\Pages\AttendancePage;
use App\Models\Tenant\Attendance;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;

class AttendanceTable
{
    public static function tableColumns(): array
    {
        return [
            TextColumn::make('date')
                ->label('Date')
                ->searchable()
                ->sortable()
            // ->action(function (Attendance $record, AttendancePage $livewire): void {
            //     // dd($record);
            //     $livewire->openPhotoModal($record);

            // })
            ,
            TextColumn::make('Branch')
                ->label('Branch')
                ->searchable()
                ->getStateUsing(fn ($record) => $record->employeeAssignment->branch->name),
            TextColumn::make('status')
                ->label('Status')
                ->sortable()
                ->badge()
                ->getStateUsing(function ($record) {
                    // dd($record);
                    if ($record->status == 'off') {
                        return 'Off '.$record->attendance_type;
                    }

                    return $record->status;
                    // return Carbon::parse($record->logs?->where('type', 'in')->first()?->logged_at)->toTimeString();
                })
                ->formatStateUsing(function (?string $state, $record): string {
                    if ($record->status == 'off') {
                        $typeLabel = match ($record->attendance_type) {
                            'working_day' => __('Working Day'),
                            'off_day' => __('Weekend / Off Day'),
                            'holiday' => __('Holiday'),
                            'leave' => __('Leave'),
                            'override' => __('Override'),
                            default => (string) $record->attendance_type,
                        };

                        return __('Off (:type)', ['type' => $typeLabel]);
                    }

                    return match ($state) {
                        'early' => __('Early'),
                        'present' => __('Present'),
                        'late' => __('Late'),
                        'absent' => __('Absent'),
                        default => (string) $state,
                    };
                })
                ->color(fn (string $state): string => match ($state) {
                    'early' => 'success',
                    'present' => 'primary',
                    'late' => 'danger',
                    'absent' => 'gray',
                    default => 'info',
                }),
            TextColumn::make('Check In')
                ->label('Check In')
                ->sortable()
                ->getStateUsing(function ($record) {
                    return Carbon::parse($record->logs?->where('type', 'in')->first()?->logged_at)->toTimeString();
                }),
            TextColumn::make('Check Out')
                ->label('Check Out')
                ->sortable()
                ->getStateUsing(function ($record) {
                    $logged_at = $record->logs?->where('type', 'out')->first()?->logged_at;

                    return $logged_at ? Carbon::parse($record->logs?->where('type', 'out')->first()?->logged_at)->toTimeString() : '--:--';
                }),
            TextColumn::make('overtime')
                ->label('Overtime')
                ->sortable(),
            // TextColumn::make('notes')
            //     ->searchable(),
            // TextColumn::make('Note Out')
            //     ->searchable()
            //     ->getStateUsing(fn ($record) => $record->logs?->where('type', 'out')->first()?->notes),
        ];
    }
}
