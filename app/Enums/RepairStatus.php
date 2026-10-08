<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RepairStatus: string implements HasLabel, HasColor
{
    case Incoming = 'incoming';
    case Checking = 'checking';
    case WaitingConfirmation = 'waiting_confirmation';
    case InService = 'in_service';
    case PartialyDone = 'partially_done';
    case ReadyToPickup = 'ready_to_pickup';
    case Delivered = 'delivered';
    case NotPossible = 'not_possible';
    case Cancel = 'cancel';

    public function label(): string
    {
        return match ($this) {
            self::Incoming => 'Incoming',
            self::Checking => 'Checking',
            self::WaitingConfirmation => 'Waiting Confirmation',
            self::InService => 'In Service',
            self::PartialyDone => 'Partially Done',
            self::ReadyToPickup => 'Ready To Pickup',
            self::Delivered => 'Delivered',
            self::NotPossible => 'Not Possible',
            self::Cancel => 'Cancel',
        };
    }

    public function colors(): string
    {
        return match ($this) {
            self::Incoming => 'gray',
            self::Checking => 'info',
            self::WaitingConfirmation => 'warning',
            self::InService => 'warning',
            self::PartialyDone => 'warning',
            self::ReadyToPickup => 'success',
            self::Delivered => 'success',
            self::NotPossible => 'danger',
            self::Cancel => 'danger',
        };
    }

    public function getLabel(): ?string
    {
        return $this->label();
    }

    public function getColor(): string | array | null
    {
        return $this->colors();
    }
}
