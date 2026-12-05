<?php

namespace App\Filament\Pages\Auth;

use App\Http\Middleware\SetLocale;
use Filament\Auth\Pages\EditProfile;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class CentralEditProfile extends EditProfile
{
    protected bool $localeChanged = false;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                Select::make('locale')
                    ->label('Language')
                    ->options(fn (): array => SetLocale::supportedLocales())
                    ->placeholder(function (): string {
                        $default = SetLocale::defaultLocaleForCurrentContext();
                        $defaultName = SetLocale::supportedLocales()[$default] ?? strtoupper($default);

                        return __('Follow Default (:language)', ['language' => $defaultName]);
                    })
                    ->nullable()
                    ->in(fn (): array => array_keys(SetLocale::supportedLocales()))
                    ->helperText(fn (): string => __('Leave empty to follow the default language.')),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
                $this->getCurrentPasswordFormComponent(),
            ]);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $previousLocale = $record->locale;

        if (array_key_exists('locale', $data)) {
            $data['locale'] = SetLocale::normalizeLocale($data['locale']);
        }

        $record = parent::handleRecordUpdate($record, $data);

        if ($previousLocale !== $record->locale) {
            $this->localeChanged = true;
            SetLocale::syncCookie($record->locale);
            SetLocale::apply($record->preferredLocale());
        }

        return $record;
    }

    protected function getRedirectUrl(): ?string
    {
        return $this->localeChanged ? static::getUrl() : parent::getRedirectUrl();
    }
}
