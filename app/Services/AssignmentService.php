<?php

namespace App\Services;

use App\Models\Tenant\EmployeeAssignment;
use App\Models\Tenant\User;
use Carbon\Carbon;
use Exception;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class AssignmentService
{
    public function isExists(CreateAction $action, array $data) {

        $exists = EmployeeAssignment::query()
            ->where('employee_id', $data['employee_id'])
            ->where('branch_id', $data['branch_id'])
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', today());
            })
            ->exists();

        if ($exists) {
            Notification::make()
                ->title('Assignment aktif sudah ada.')
                ->danger()
                ->send();

                $action->halt();
        }
    }

    public function isWorkingDay(EmployeeAssignment $assignment, Carbon $date) : bool
    {
        return $assignment?->workSchedule?->days
            ?->firstWhere('day_of_week', $date->dayOfWeek())
            ?->is_working_days ?? false;
    }


}

?>
