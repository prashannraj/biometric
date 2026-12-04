<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Models\AttendanceLog;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Shift;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class AttendanceCalculatorService
{
    /**
     * Recalculate and persist daily attendance for an employee on a given date.
     */
    public function recalculateForEmployeeAndDate(Employee $employee, CarbonInterface|string $date): ?DailyAttendance
    {
        $targetDate = $date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)->startOfDay()
            : CarbonImmutable::parse($date)->startOfDay();

        $dateString = $targetDate->toDateString();

        $logs = AttendanceLog::query()
            ->where('emp_pin', $employee->emp_pin)
            ->whereDate('punch_time', $dateString)
            ->orderBy('punch_time')
            ->get();

        if ($logs->isEmpty()) {
            return $this->handleEmptyLogsForDate($employee, $dateString);
        }

        $firstIn = CarbonImmutable::instance($logs->first()->punch_time);
        $lastOut = $logs->count() > 1
            ? CarbonImmutable::instance($logs->last()->punch_time)
            : null;

        $workedMinutes = $lastOut !== null && $lastOut->greaterThan($firstIn)
            ? (int) $firstIn->diffInMinutes($lastOut)
            : 0;

        $employee->loadMissing('shift');
        $metrics = $this->calculateShiftMetrics($employee->shift, $dateString, $firstIn, $lastOut);

        return $this->upsertDailyAttendance($employee, $dateString, [
            'first_in' => $firstIn,
            'last_out' => $lastOut,
            'late_minutes' => $metrics['late_minutes'],
            'early_leave_minutes' => $metrics['early_leave_minutes'],
            'overtime_minutes' => $metrics['overtime_minutes'],
            'worked_minutes' => $workedMinutes,
            'status' => $metrics['status'],
        ]);
    }

    /**
     * Scan all distinct punch dates for an employee and recalculate their daily attendances.
     */
    public function recalculateAllForEmployee(Employee $employee): int
    {
        $dates = AttendanceLog::query()
            ->where('emp_pin', $employee->emp_pin)
            ->selectRaw('DATE(punch_time) as log_date')
            ->distinct()
            ->orderBy('log_date')
            ->pluck('log_date');

        $recalculated = 0;

        foreach ($dates as $logDate) {
            if ($logDate === null || $logDate === '') {
                continue;
            }

            if ($this->recalculateForEmployeeAndDate($employee, (string) $logDate) !== null) {
                $recalculated++;
            }
        }

        return $recalculated;
    }

    /**
     * Find all attendance logs matching registered employees and recalculate their daily attendance.
     */
    public function recalculateAllUnassigned(): int
    {
        $employees = Employee::query()
            ->with('shift')
            ->get()
            ->keyBy('emp_pin');

        if ($employees->isEmpty()) {
            return 0;
        }

        $pairs = AttendanceLog::query()
            ->whereIn('emp_pin', $employees->keys()->all())
            ->selectRaw('emp_pin, DATE(punch_time) as log_date')
            ->distinct()
            ->orderBy('log_date')
            ->get();

        $recalculated = 0;

        foreach ($pairs as $pair) {
            $employee = $employees->get($pair->emp_pin);
            $logDate = $pair->log_date;

            if ($employee === null || $logDate === null || $logDate === '') {
                continue;
            }

            if ($this->recalculateForEmployeeAndDate($employee, (string) $logDate) !== null) {
                $recalculated++;
            }
        }

        return $recalculated;
    }

    /**
     * Calculate worked/late/early/overtime minutes and status from explicit punch times.
     *
     * Unlike {@see recalculateForEmployeeAndDate()} this never touches stored records; it is
     * used to authoritatively derive the daily summary when an admin edits a record by hand.
     *
     * @return array{
     *     worked_minutes: int,
     *     late_minutes: int,
     *     early_leave_minutes: int,
     *     overtime_minutes: int,
     *     status: AttendanceStatus,
     * }
     */
    public function calculateMetrics(
        ?Shift $shift,
        string $dateString,
        ?CarbonImmutable $firstIn,
        ?CarbonImmutable $lastOut,
    ): array {
        $workedMinutes = $firstIn !== null && $lastOut !== null && $lastOut->greaterThan($firstIn)
            ? (int) $firstIn->diffInMinutes($lastOut)
            : 0;

        if ($firstIn === null || $shift === null) {
            return [
                'worked_minutes' => $workedMinutes,
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
                'overtime_minutes' => 0,
                'status' => $firstIn === null ? AttendanceStatus::Absent : AttendanceStatus::Present,
            ];
        }

        $metrics = $this->calculateShiftMetrics($shift, $dateString, $firstIn, $lastOut);

        return [
            'worked_minutes' => $workedMinutes,
            'late_minutes' => $metrics['late_minutes'],
            'early_leave_minutes' => $metrics['early_leave_minutes'],
            'overtime_minutes' => $metrics['overtime_minutes'],
            'status' => $metrics['status'],
        ];
    }

    /**
     * Handle a date with no raw punch logs (preserving Leave/Holiday or marking active employees Absent).
     */
    private function handleEmptyLogsForDate(Employee $employee, string $dateString): ?DailyAttendance
    {
        $hasApprovedLeave = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', LeaveRequestStatus::Approved)
            ->whereDate('start_date', '<=', $dateString)
            ->whereDate('end_date', '>=', $dateString)
            ->exists();

        $existing = DailyAttendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', $dateString)
            ->first();

        $preservedStatus = null;
        if ($hasApprovedLeave) {
            $preservedStatus = AttendanceStatus::Leave;
        } elseif ($existing !== null && in_array($existing->status, [AttendanceStatus::Leave, AttendanceStatus::Holiday], true)) {
            $preservedStatus = $existing->status;
        }

        if ($preservedStatus === null && ! $employee->is_active) {
            return null;
        }

        return $this->upsertDailyAttendance($employee, $dateString, [
            'first_in' => null,
            'last_out' => null,
            'late_minutes' => 0,
            'early_leave_minutes' => 0,
            'overtime_minutes' => 0,
            'worked_minutes' => 0,
            'status' => $preservedStatus ?? AttendanceStatus::Absent,
        ]);
    }

    /**
     * Find or create the daily attendance record by date and persist attributes.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function upsertDailyAttendance(Employee $employee, string $dateString, array $attributes): DailyAttendance
    {
        $daily = DailyAttendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', $dateString)
            ->first() ?? new DailyAttendance([
                'employee_id' => $employee->id,
                'attendance_date' => $dateString,
            ]);

        $daily->fill($attributes);
        $daily->save();

        return $daily;
    }

    /**
     * Calculate late, early leave, overtime, and status against the assigned shift.
     *
     * @return array{
     *     late_minutes: int,
     *     early_leave_minutes: int,
     *     overtime_minutes: int,
     *     status: AttendanceStatus,
     * }
     */
    private function calculateShiftMetrics(
        ?Shift $shift,
        string $dateString,
        CarbonImmutable $firstIn,
        ?CarbonImmutable $lastOut,
    ): array {
        if ($shift === null) {
            return [
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
                'overtime_minutes' => 0,
                'status' => AttendanceStatus::Present,
            ];
        }

        $shiftStart = CarbonImmutable::parse("{$dateString} {$shift->start_time}");
        $shiftEnd = CarbonImmutable::parse("{$dateString} {$shift->end_time}");

        if ($shiftEnd->lessThanOrEqualTo($shiftStart)) {
            $shiftEnd = $shiftEnd->addDay();
        }

        $graceInDeadline = $shiftStart->addMinutes($shift->grace_in_minutes);
        $isLate = $firstIn->greaterThan($graceInDeadline);
        $lateMinutes = $isLate ? (int) $shiftStart->diffInMinutes($firstIn) : 0;

        $earlyLeaveMinutes = 0;
        $overtimeMinutes = 0;

        if ($lastOut !== null) {
            $graceOutBoundary = $shiftEnd->subMinutes($shift->grace_out_minutes);
            if ($lastOut->lessThan($graceOutBoundary)) {
                $earlyLeaveMinutes = (int) $lastOut->diffInMinutes($shiftEnd);
            }

            $overtimeThreshold = $shiftEnd->addMinutes($shift->overtime_after_minutes);
            if ($lastOut->greaterThan($overtimeThreshold)) {
                $overtimeMinutes = (int) $shiftEnd->diffInMinutes($lastOut);
            }
        }

        return [
            'late_minutes' => $lateMinutes,
            'early_leave_minutes' => $earlyLeaveMinutes,
            'overtime_minutes' => $overtimeMinutes,
            'status' => $isLate ? AttendanceStatus::Late : AttendanceStatus::Present,
        ];
    }
}
