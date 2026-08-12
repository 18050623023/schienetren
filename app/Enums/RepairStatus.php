<?php

namespace App\Enums;

enum RepairStatus: string
{
    case Incoming = 'incoming';
    case WaitingSparepart = 'waiting_sparepart';
    case SparepartArrived = 'sparepart_arrived';
    case InService = 'in_service';
    case ReadyToPickup = 'ready_to_pickup';
    case TransferTechnician = 'transfer_technician';
    case NotPossible = 'not_possible';
    case WaitingConfirmation = 'waiting_confirmation';
    case RunningTest = 'running_test';
    case Cancel = 'cancel';

    public function label(): string
    {
        return match ($this) {
            self::Incoming => 'Servis Masuk',
            self::WaitingSparepart => 'Menunggu Sparepart',
            self::SparepartArrived => 'Sparepart Datang',
            self::InService => 'Proses Servis',
            self::ReadyToPickup => 'Bisa Diambil',
            self::TransferTechnician => 'Oper Teknisi Lain',
            self::NotPossible => 'Tidak Bisa',
            self::WaitingConfirmation => 'Menunggu Konfirmasi/Acc',
            self::RunningTest => 'Runing Test/QC',
            self::Cancel => 'Cancel',
        };
    }

    public function colors(): string
    {
        return match ($this) {
            self::Incoming => 'primary',
            self::WaitingSparepart => 'warning',
            self::SparepartArrived => 'warning',
            self::InService => 'warning',
            self::ReadyToPickup => 'success',
            self::TransferTechnician => 'warning',
            self::NotPossible => 'danger',
            self::WaitingConfirmation => 'warning',
            self::RunningTest => 'warning',
            self::Cancel => 'danger',
        };
    }
}
