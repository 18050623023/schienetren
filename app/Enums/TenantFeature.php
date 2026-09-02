<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TenantFeature: string implements HasLabel
{
    case BRANCH = 'branch';
    case CLIENT = 'client';
    case TENANT = 'tenant';
    case ACM = 'acm';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::BRANCH => 'Fitur Branch',
            self::CLIENT => 'Fitur Client',
            self::TENANT => 'Fitur Tenant',
            self::ACM => 'Fitur Access Control Management',
        };
    }

    public function getType(): string
    {
        return match ($this) {
            self::BRANCH, self::CLIENT, self::TENANT => 'number',
            self::ACM => 'boolean',
        };
    }

    public function getDefaultValue(): mixed
    {
        return match ($this) {
            self::BRANCH, self::CLIENT, self::TENANT => 0,
            self::ACM => false,
        };
    }

    /**
     * Get default features with their respective default values
     */
    public static function getDefaults(): array
    {
        $defaults = [];
        foreach (self::cases() as $case) {
            $defaults[$case->value] = $case->getDefaultValue();
        }
        return $defaults;
    }
}
