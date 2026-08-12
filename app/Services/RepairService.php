<?php

namespace App\Services;

use App\Models\Tenant\Branch;
use App\Models\Tenant\Repair;

class RepairService
{
    protected $repairCode = 'REP-%s-%06d';
    protected $invoiceCode = 'INV-%s-%06d';

    public function generateRepairCode( Branch $branch, bool $lock = false): array {
        $query = Repair::query()
            ->where('branch_id', $branch->id);

        if ($lock) {
            $query->lockForUpdate();
        }

        $lastSequence = $query->max('sequence');

        $sequence = ($lastSequence ?? 0) + 1;

        return [
            'code' => sprintf( $this->repairCode, $branch->code, $sequence),
            'sequence' => $sequence,
        ];
    }


}

?>
