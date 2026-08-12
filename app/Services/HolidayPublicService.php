<?php

namespace App\Services;

use App\Models\Tenant\Branch;
use App\Models\Tenant\EmployeeAssignment;
use App\Models\Tenant\Holiday;
use App\Models\Tenant\User;
use Carbon\Carbon;
use Exception;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class HolidayPublicService
{
    public function queryHoliday(string $branchId, Carbon $date)
    {
        return Holiday::query()
            ->where('is_active', true)
            ->where(function ($query) use ($branchId) {
                // Kondisi 1: Libur Nasional / Berlaku untuk SEMUA cabang
                // (Tidak ada catatan relasi di tabel pivot)
                $query->doesntHave('branches')

                    // Kondisi 2: Libur Khusus Cabang Tertentu
                    // (Ada catatan relasi yang cocok dengan $branchId di tabel pivot)
                    ->orWhereHas('branches', function ($q) use ($branchId) {
                        $q->where('id', $branchId); // Sesuaikan dengan nama kolom ID di tabel branch Anda
                    });
            })
            ->where(function ($query) use ($date) {
                $query->where(function ($query) use ($date) {
                    $query->where('recurrence_type', 'one_time')
                        ->whereDate('date', $date);
                });

                $query->orWhere(function ($query) use ($date) {
                    $query->where('recurrence_type', 'monthly')
                        ->where('day', $date->day);
                });

                $query->orWhere(function ($query) use ($date) {
                    $query->where('recurrence_type', 'yearly')
                        ->where('month', $date->month)
                        ->where('day', $date->day);
                });
            });
    }

    public function getHoliday(string $branchId, Carbon $date)
    {
        // dd($date->month);

        return $this->queryHoliday($branchId, $date)->get();
        // return $branch->holidays()->whereDate('date', $date)->exists();

    }

    public function isHoliday(string $branchId, Carbon $date)
    {
        return $this->queryHoliday($branchId, $date)->exists();

    }

}

?>
