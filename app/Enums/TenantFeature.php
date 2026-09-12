<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TenantFeature: string implements HasLabel
{
    // Fitur Core (Masih digunakan di logic hardcode seperti TenantPolicy)
    case TENANT = 'tenant';

    // Fitur dari Database
    case MAX_USER = 'max_user';
    case MAX_BRANCH = 'max_branch';
    case WA_GATEWAY = 'wa_gateway';
    case LEAVE = 'leave';
    case HOLIDAY = 'holiday';
    case SHIFT_MANAGEMENT = 'shift_management';
    case KANBAN_TECHNICIAN = 'kanban_technician';
    case CLIENT = 'client';

    public function getLabel(): ?string
    {
        static $labels = null;
        if ($labels === null) {
            $labels = \App\Models\Feature::pluck('name', 'code')->toArray();
        }

        return $labels[$this->value] ?? str($this->value)->headline()->toString();
    }

    public function getType(): string
    {
        static $types = null;
        if ($types === null) {
            $types = \App\Models\Feature::pluck('type', 'code')->toArray();
        }

        return $types[$this->value] ?? 'boolean';
    }

    public function getDefaultValue(): mixed
    {
        return match ($this->getType()) {
            'limit', 'number' => 0,
            'boolean' => false,
            default => null,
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
