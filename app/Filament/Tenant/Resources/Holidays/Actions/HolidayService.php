<?php

namespace App\Filament\Tenant\Resources\Holidays\Actions;

use App\Models\Tenant\Holiday;
use App\Models\Tenant\HolidayTemplate;
use Carbon\Carbon;

//
//
// TIDAK DI PAKAI
//
//
//

class HolidayService
{
    public static function generateFromTemplate(HolidayTemplate $template, array $data = []): Holiday
    {
        $year = now()->year;

        $date = match ($template->recurrence_type) {
            'yearly' => Carbon::create(
                $year,
                $template->month,
                $template->day
            ),

            'monthly' => Carbon::create(
                $year,
                now()->month,
                $template->day
            ),
        };

        return Holiday::updateOrCreate(
            [
                'holiday_template_id' => $template->id,
            ],
            [
                'name' => $template->name,
                'date' => $date,
                'type' => $template->type,
                'branch_id' => $template->branch_id,
                'is_active' => $data['is_active'] ?? $template->is_active,
                'is_generated' => true,
            ]
        );
    }

    public static function regenerate(HolidayTemplate $template): void
    {
        // Holiday::where('holiday_template_id', $template->id)->delete();

        self::generateFromTemplate($template);
    }
}
