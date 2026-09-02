<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TenantAddon: string implements HasLabel
{
    case WHATSAPP_NOTIFICATION = 'whatsapp_notification';
    case CUSTOM_DOMAIN = 'custom_domain';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::WHATSAPP_NOTIFICATION => 'Notifikasi WhatsApp',
            self::CUSTOM_DOMAIN => 'Custom Domain',
        };
    }
}
