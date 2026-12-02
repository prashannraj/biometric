<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DailyAttendance;
use App\Models\Employee;
use Carbon\CarbonInterface;

class AttendanceCalculationService
{
    public function __construct(
        private readonly AttendanceCalculatorService $calculator,
    ) {}

    /**
     * Recalculate and persist daily attendance for an employee on a given date.
     */
    public function recalculateForEmployeeDate(Employee $employee, CarbonInterface|string $date): ?DailyAttendance
    {
        return $this->calculator->recalculateForEmployeeAndDate($employee, $date);
    }
}
