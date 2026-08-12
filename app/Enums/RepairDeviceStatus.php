<?php

namespace App\Enums;

enum RepairDeviceStatus :string
{
    case Received = 'received';
    case Queue = 'queue';
    case Diagnosing = 'diagnosing';
    case WaitingApproval = 'waiting_approval';
    case WaitingPart = 'waiting_part';
    case Repairing = 'repairing';
    case QC = 'qc';
    case ReadyPickup = 'ready_pickup';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
}
