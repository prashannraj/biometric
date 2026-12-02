<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\DailyAttendance;
use App\Models\Department;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AttendanceController extends Controller
{
    /**
     * Display the daily attendance report with date, department, status, and search filters.
     */
    public function daily(Request $request): View
    {
        $selectedDate = $this->resolveSelectedDate($request);
        $search = trim((string) $request->query('search', ''));
        $departmentId = $request->query('department_id');
        $statusFilter = trim((string) $request->query('status', ''));

        $query = DailyAttendance::query()
            ->with(['employee.department', 'employee.designation', 'employee.shift'])
            ->whereDate('attendance_date', $selectedDate)
            ->orderBy('first_in')
            ->orderBy('employee_id');

        if ($search !== '') {
            $query->whereHas('employee', static function ($employeeQuery) use ($search): void {
                $employeeQuery->where('full_name', 'like', "%{$search}%")
                    ->orWhere('emp_pin', 'like', "%{$search}%")
                    ->orWhere('sanket_number', 'like', "%{$search}%");
            });
        }

        if (is_numeric($departmentId)) {
            $query->whereHas('employee', static function ($employeeQuery) use ($departmentId): void {
                $employeeQuery->where('department_id', (int) $departmentId);
            });
        }

        if ($statusFilter !== '' && AttendanceStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        return view('attendance.daily', [
            'dailyAttendances' => $query->get(),
            'departments' => Department::query()->orderBy('name')->get(),
            'statuses' => AttendanceStatus::cases(),
            'selectedDate' => $selectedDate,
            'search' => $search,
            'selectedDepartmentId' => is_numeric($departmentId) ? (int) $departmentId : null,
            'selectedStatus' => $statusFilter,
        ]);
    }

    /**
     * Stream the daily attendance report for the selected date as a downloadable CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $selectedDate = $this->resolveSelectedDate($request);

        $records = DailyAttendance::query()
            ->with(['employee.department', 'employee.designation', 'employee.shift'])
            ->whereDate('attendance_date', $selectedDate)
            ->orderBy('employee_id')
            ->get();

        $filename = "daily-attendance-{$selectedDate}.csv";

        return response()->streamDownload(function () use ($records, $selectedDate): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'Date',
                'Sanket No.',
                'EMP PIN',
                'Full Name',
                'Designation',
                'Department',
                'Shift',
                'First In',
                'Last Out',
                'Late (min)',
                'Early Leave (min)',
                'Overtime (min)',
                'Worked (min)',
                'Status',
            ]);

            foreach ($records as $record) {
                fputcsv($handle, [
                    $record->attendance_date?->toDateString() ?? $selectedDate,
                    $record->employee?->sanket_number ?? '',
                    $record->employee?->emp_pin ?? '',
                    $record->employee?->full_name ?? '',
                    $record->employee?->designation?->title ?? '',
                    $record->employee?->department?->name ?? '',
                    $record->employee?->shift?->name ?? '',
                    $record->first_in?->format('H:i:s') ?? '',
                    $record->last_out?->format('H:i:s') ?? '',
                    $record->late_minutes,
                    $record->early_leave_minutes,
                    $record->overtime_minutes,
                    $record->worked_minutes,
                    $record->status->value,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolveSelectedDate(Request $request): string
    {
        $rawDate = $request->query('date');
        if (! is_scalar($rawDate) || trim((string) $rawDate) === '') {
            return today()->toDateString();
        }

        $trimmed = trim((string) $rawDate);

        try {
            $parsed = CarbonImmutable::createFromFormat('Y-m-d', $trimmed);

            return $parsed !== false ? $parsed->toDateString() : today()->toDateString();
        } catch (Throwable) {
            return today()->toDateString();
        }
    }
}
