<?php

namespace App\Enums;

enum CompensationPackageComponentBasedOn: string
{
    case Fixed = 'fixed';
    case BasicSalary = 'basic_salary';
    case RepairService = 'repair_service';
    case RepairItem = 'repair_item';
    case Sales = 'sales';
    case Attendance = 'attendance';
    case Overtime = 'overtime_hour';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => __('Fixed'),
            self::BasicSalary => __('Basic Salary'),
            self::RepairService => __('Repair Service'),
            self::RepairItem => __('Repair Item'),
            self::Sales => __('Sales'),
            self::Attendance => __('Attendance'),
            self::Overtime => __('Overtime'),
            self::Custom => __('Custom'),
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn ($case) => [
                $case->value => $case->label(),
            ])
            ->toArray();
    }
}
