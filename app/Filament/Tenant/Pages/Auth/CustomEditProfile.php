<?php

namespace App\Filament\Tenant\Pages\Auth;

use App\Enums\TenantFeature;
use App\Http\Middleware\SetLocale;
use App\Models\Tenant\Employee;
use App\Models\Tenant\SkillLevel;
use App\Models\Tenant\SkillSpecialization;
use Filament\Actions\Action;
use Filament\Auth\Pages\EditProfile;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\EmptyState;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CustomEditProfile extends EditProfile
{
    protected bool $localeChanged = false;

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->inlineLabel(false);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (! (tenant()?->hasFeatureCode(TenantFeature::EMPLOYEE) ?? false)) {
            return $data;
        }

        $employee = Employee::where('user_id', Filament::auth()->id())->with('skills')->first();
        if ($employee) {
            $data = array_merge($data, $employee->attributesToArray());

            $skills = [];
            foreach ($employee->skills as $skill) {
                $skills[(string) Str::uuid()] = [
                    'skill_specialization_id' => $skill->skill_specialization_id,
                    'skill_level_id' => $skill->skill_level_id,
                ];
            }
            $data['skills'] = $skills;
        }

        return $data;
    }

    public function save(): void
    {
        Log::info('CustomEditProfile save() called. Checksum passed!');
        try {
            parent::save();

            if ($this->localeChanged) {
                $this->redirect(static::getUrl());
            }
        } catch (\Throwable $e) {
            Log::error('Error in save(): '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);
            throw $e;
        }
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        Log::info('handleRecordUpdate called with data', ['data' => $data]);

        $previousLocale = $record->locale;
        if (array_key_exists('locale', $data)) {
            $data['locale'] = SetLocale::normalizeLocale($data['locale']);
        }

        // Extract employee specific fields before sending to User
        $employeeFields = ['code_pegawai', 'join_date', 'phone', 'whatsapp', 'gender', 'address', 'is_active'];
        $employeeData = [];
        foreach ($employeeFields as $field) {
            if (array_key_exists($field, $data)) {
                $employeeData[$field] = $data[$field];
                unset($data[$field]);
            }
        }

        $skillsData = $data['skills'] ?? [];
        unset($data['skills']);

        // Update the User record natively
        $record = parent::handleRecordUpdate($record, $data);

        if ($previousLocale !== $record->locale) {
            $this->localeChanged = true;
            SetLocale::syncCookie($record->locale);
            SetLocale::apply($record->preferredLocale());
        }

        if (! (tenant()?->hasFeatureCode(TenantFeature::EMPLOYEE) ?? false)) {
            return $record;
        }

        // Update Employee record
        $employee = Employee::where('user_id', $record->id)->first();
        if ($employee) {
            if (! empty($employeeData)) {
                $employee->update($employeeData);
            }

            // Sync skills only if SKILL_MANAGEMENT feature is enabled
            if (tenant()->hasFeatureCode(TenantFeature::SKILL_MANAGEMENT)) {
                $employee->skills()->delete();
                foreach ($skillsData as $skill) {
                    $employee->skills()->create([
                        'skill_specialization_id' => $skill['skill_specialization_id'],
                        'skill_level_id' => $skill['skill_level_id'],
                    ]);
                }
            }
        }

        return $record;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Account Information'))
                    ->schema([
                        $this->getNameFormComponent(),
                        $this->getEmailFormComponent(),
                        Select::make('locale')
                            ->label('Language')
                            ->options(fn (): array => SetLocale::supportedLocales())
                            ->placeholder(function (): string {
                                $default = SetLocale::defaultLocaleForCurrentContext();
                                $defaultName = SetLocale::supportedLocales()[$default] ?? strtoupper($default);

                                return __('Follow Tenant Default (:language)', ['language' => $defaultName]);
                            })
                            ->nullable()
                            ->in(fn (): array => array_keys(SetLocale::supportedLocales()))
                            ->helperText(fn (): string => __('Leave empty to follow the tenant default language.')),
                        $this->getPasswordFormComponent(),
                        $this->getPasswordConfirmationFormComponent(),
                    ])
                    ->columns(2),

                EmptyState::make(__('Employee Record Not Registered'))
                    ->icon('heroicon-o-exclamation-triangle')
                    ->iconColor('warning')
                    ->description(__('Please contact HR or Admin to assign an employee ID so you can complete your address and other personal details.'))
                    ->visible(fn () => (tenant()?->hasFeatureCode(TenantFeature::EMPLOYEE) ?? false)
                        && ! Employee::where('user_id', Filament::auth()->id())->exists()),

                Group::make()
                    ->columns(2)
                    ->visible(fn () => (tenant()?->hasFeatureCode(TenantFeature::EMPLOYEE) ?? false)
                        && Employee::where('user_id', Filament::auth()->id())->exists())
                    ->schema([
                        Section::make(__('Personal Information (Employee)'))
                            ->schema([
                                TextInput::make('code_pegawai')
                                    ->label('Employee Code')
                                    ->disabled()
                                    ->dehydrated(false),

                                DatePicker::make('join_date')
                                    ->label('Join Date')
                                    ->disabled()
                                    ->dehydrated(false),

                                TextInput::make('phone')
                                    ->required()
                                    ->tel()
                                    ->placeholder('8xxxxxxxxxx')
                                    ->telRegex('/^8[1-9][0-9]{6,10}$/')
                                    ->prefix('+62')
                                    ->suffixAction(
                                        Action::make('copy')
                                            ->icon('heroicon-o-clipboard')
                                            ->action(fn (Set $set, Get $get) => $set('whatsapp', $get('phone')))
                                            ->tooltip(fn (): string => __('Copy to WhatsApp'))
                                    ),

                                TextInput::make('whatsapp')
                                    ->required()
                                    ->prefix('+62')
                                    ->tel(),

                                Select::make('gender')
                                    ->options(fn (): array => [
                                        'male' => __('Male'),
                                        'female' => __('Female'),
                                    ])
                                    ->required(),

                                Textarea::make('address')
                                    // ->columnSpan(2)
                                    ->required(),
                            ])
                            ->columns(2),

                        Section::make(__('Skills'))
                            ->visible(fn () => tenant()->hasFeatureCode(TenantFeature::SKILL_MANAGEMENT))
                            ->schema([
                                Repeater::make('skills')
                                    ->hiddenLabel()
                                    ->schema([
                                        Select::make('skill_specialization_id')
                                            ->label('Skill')
                                            ->options(SkillSpecialization::pluck('name', 'id'))
                                            ->required()
                                            ->searchable()
                                            ->createOptionForm([
                                                TextInput::make('name')
                                                    ->label('Skill Name')
                                                    ->required(),
                                            ])
                                            ->createOptionUsing(fn (array $data) => SkillSpecialization::create($data)->id),

                                        Select::make('skill_level_id')
                                            ->label('Level')
                                            ->options(SkillLevel::pluck('name', 'id'))
                                            ->required()
                                            ->searchable()
                                            ->createOptionForm([
                                                TextInput::make('name')
                                                    ->label('Level Name')
                                                    ->required(),
                                            ])
                                            ->createOptionUsing(fn (array $data) => SkillLevel::create($data)->id),
                                    ])
                                    ->columns(2),
                            ]),
                    ]),
            ]);
    }
}
