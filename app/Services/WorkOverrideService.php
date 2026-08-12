<?php

namespace App\Services;

use App\Models\Tenant\EmployeeAssignment;
use App\Models\Tenant\User;
use App\Models\Tenant\WorkScheduleOverride;
use Carbon\Carbon;
use Exception;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class WorkOverrideService
{
    public function queryWorkScheduleOverride(EmployeeAssignment $assignment, Carbon $date)
    {
        // dd($date);
        return WorkScheduleOverride::query()
                ->where('employee_assignment_id', $assignment->id)
                ->whereDate('date', $date)
                ->where('approval_status', 'approved');
    }

    public function getWorkScheduleOverride(EmployeeAssignment $assignment, Carbon $date)
    {
        return $this->queryWorkScheduleOverride($assignment, $date)->get()->first();
    }

    public function isWorkScheduleOverride(EmployeeAssignment $assignment, Carbon $date)
    {
        return $this->queryWorkScheduleOverride($assignment, $date)->exists();
    }

    public function overrideIsWorkingDay(EmployeeAssignment $assignment, Carbon $date)
    {
        return $this->queryWorkScheduleOverride($assignment, $date)->get()->first()?->is_working_days ?? false;
    }

}

?>
