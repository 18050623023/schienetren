<?php

namespace App\Filament\Tenant\Resources\Attendances\Pages;

use App\Filament\Forms\Components\GeofenceMap;
use App\Filament\Tenant\Resources\Attendances\AttendanceResource;
use App\Models\Tenant\EmployeeAssignment;
use Carbon\Carbon;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ViewAttendance extends ViewRecord
{
    protected static string $resource = AttendanceResource::class;

    // protected function getHeaderActions(): array
    // {
    //     return [
    //         EditAction::make(),
    //     ];
    // }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Ambil instance record Attendance yang sedang dibuka
        $record = $this->getRecord();

        // Ambil data log menggunakan relasi (pastikan model Attendance punya relasi logs())
        // Menggunakan ?-> (Optional Chaining) agar aman jika data kosong
        $logIn = $record->logs->where('type', 'in')->first();
        $logOut = $record->logs->where('type', 'out')->first();

        // Manipulasi array $data dengan menyuntikkan data dari tabel attendance_logs
        $data['time_in'] = $logIn ? Carbon::parse($logIn->logged_at)->format('H:i') : '--:--';
        $data['time_out'] = $logOut ? Carbon::parse($logOut->logged_at)->format('H:i') : '--:--';

        $data['photo_in'] = $logIn ? $logIn->photo : null;
        $data['photo_out'] = $logOut ? $logOut->photo : null;

        $data['latitude_in'] = $logIn ? $logIn->latitude : null;
        $data['latitude_out'] = $logOut ? $logOut->latitude : null;

        $data['longitude_in'] = $logIn ? $logIn->longitude : null;
        $data['longitude_out'] = $logOut ? $logOut->longitude : null;

        $data['accuracy_in'] = $logIn?->accuracy;
        $data['accuracy_out'] = $logOut?->accuracy;

        $data['distance_in'] = $logIn?->distance;
        $data['distance_out'] = $logOut?->distance;

        $data['late_in'] = $logIn ? $logIn->late_minutes : null;
        $data['late_out'] = $logOut ? $logOut->late_minutes : null;

        $data['early_in'] = $logIn ? $logIn->early_minutes : null;
        $data['early_out'] = $logOut ? $logOut->early_minutes : null;

        $data['notes_out'] = $logOut ? $logOut->notes : null;

        return $data;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('attendance_type')
                    ->label('Attendance Type')
                    // ->disabled()
                    ->options([
                        'working_day' => __('Working Day'),
                        'off_day' => __('Weekend / Off Day'),
                        'holiday' => __('Holiday'),
                        'leave' => __('Leave'),
                        'override' => __('Override'),
                    ])
                    ->columnSpanFull(),
                Section::make(__('Attendance Information'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('employee_assignment_id')
                            ->label('Employee')
                            ->live()
                            ->searchable()
                            ->disabled(fn (Get $get) => ! $get('date'))
                            ->options(function (Get $get, $record) {
                                // dd($record->logs->where('type', 'in')->first()->logged_at);
                                // 1. Ambil data tanggal dari form
                                $date = $get('date');

                                // 2. Cegah query berjalan jika tanggal belum diisi oleh user
                                if (! $date) {
                                    return [];
                                }

                                // 3. Ambil data employee assignment berdasarkan tanggal
                                return EmployeeAssignment::with('employee') // Load relasi employee
                                    ->where('start_date', '<=', $date)
                                    // ->where('end_date', '>=', $date)
                                    ->where(function ($query) use ($date) {
                                        $query->whereNull('end_date')
                                            ->orWhereDate('end_date', '>=', $date);
                                    })
                                    ->get() // Ambil datanya dulu dari database
                                    ->pluck('employee.name', 'id'); // Ambil nama dari relasi, dan gunakan employee_id sebagai value select
                            }),

                        TextInput::make('overtime')
                            ->label('Overtime')
                            ->placeholder(__('Overtime in minutes'))
                            ->numeric()
                            ->hidden(fn (Get $get) => $get('type') == 'in')
                            ->disabled(fn (Get $get) => $get('type') == 'in'),

                        DatePicker::make('date')
                            ->label('Date'),
                        Textarea::make('notes')
                            ->label('Notes')
                            ->hidden(fn (Get $get) => $get('type') == 'out')
                            ->placeholder(fn (Get $get) => $get('type') == 'in' ? __('Reason for manual attendance entry') : __('Notes for check-out attendance')),
                    ]),

                Section::make(__('Check In'))
                    ->columns(2)
                    ->schema([
                        TimePicker::make('time_in')
                            ->label('Time In'),
                        Textarea::make('notes_in')
                            ->label('Check-In Notes'),
                        TextInput::make('late_in')
                            ->label('Late (Minutes)'),
                        TextInput::make('early_in')
                            ->label('Early (Minutes)'),
                        TextInput::make('accuracy_in')
                            ->label('GPS Accuracy'),
                        TextInput::make('distance_in')
                            ->label('Distance'),
                        TextInput::make('latitude_in')
                            ->label('Latitude'),
                        TextInput::make('longitude_in')
                            ->label('Longitude'),
                        GeofenceMap::make('map_in')
                            ->label('Map')
                            ->columnSpanFull()
                            ->live()
                            ->latitudeField('latitude_in')
                            ->longitudeField('longitude_in'),
                        // ->mode('admin')
                        // ->permanentCircle(fn (Get $get) => $get('latitude_in'), fn (Get $get) => $get('longitude_in')),
                    ]),
                Section::make(__('Check Out'))
                    ->columns(2)
                    ->schema([
                        TimePicker::make('time_out')
                            ->label('Time Out'),
                        Textarea::make('notes_out')
                            ->label('Check-Out Notes'),
                        TextInput::make('late_out')
                            ->label('Late (Minutes)'),
                        TextInput::make('early_out')
                            ->label('Early (Minutes)'),
                        TextInput::make('accuracy_out')
                            ->label('GPS Accuracy'),
                        TextInput::make('distance_out')
                            ->label('Distance'),
                        TextInput::make('latitude_out')
                            ->label('Latitude'),
                        TextInput::make('longitude_out')
                            ->label('Longitude'),
                        GeofenceMap::make('map_out')
                            ->label('Map')
                            ->columnSpanFull()
                            ->live()
                            ->latitudeField('latitude_out')
                            ->longitudeField('longitude_out'),
                        // ->mode('admin')
                        // ->permanentCircle(fn (Get $get) => $get('latitude_in'), fn (Get $get) => $get('longitude_in')),
                    ]),

            ]);
    }
}
