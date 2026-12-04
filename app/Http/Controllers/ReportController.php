<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\DailyAttendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\OfficeSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $mode = $this->resolveMode($request);
        $departmentId = $this->resolveDepartmentId($request);
        $search = trim((string) $request->query('search', ''));
        $preparedById = $request->query('prepared_by_id');
        $approvedById = $request->query('approved_by_id');

        $range = $this->resolveRange($request, $mode);
        $rows = $this->buildRows($range['start'], $range['end'], $departmentId, $search);

        $employees = Employee::query()->active()->orderBy('emp_pin')->get();

        return view('reports.index', [
            'mode' => $mode,
            'label' => $range['label'],
            'start' => $range['start'],
            'end' => $range['end'],
            'selectedDate' => $request->query('date'),
            'selectedMonth' => $request->query('month'),
            'selectedYear' => $request->query('year'),
            'selectedStartDate' => $request->query('start_date'),
            'selectedEndDate' => $request->query('end_date'),
            'selectedDepartmentId' => $departmentId,
            'search' => $search,
            'preparedById' => $preparedById,
            'approvedById' => $approvedById,
            'departments' => Department::query()->orderBy('name')->get(),
            'employees' => $employees,
            'rows' => $rows,
        ]);
    }

    public function print(Request $request): View
    {
        $mode = $this->resolveMode($request);
        $departmentId = $this->resolveDepartmentId($request);
        $search = trim((string) $request->query('search', ''));
        $preparedById = $request->query('prepared_by_id');
        $approvedById = $request->query('approved_by_id');

        $range = $this->resolveRange($request, $mode);
        $rows = $this->buildRows($range['start'], $range['end'], $departmentId, $search);

        $preparedBy = $preparedById ? Employee::query()->find($preparedById) : null;
        $approvedBy = $approvedById ? Employee::query()->find($approvedById) : null;
        $office = OfficeSetting::current();

        return view('reports.print', [
            'mode' => $mode,
            'label' => $range['label'],
            'start' => $range['start'],
            'end' => $range['end'],
            'selectedDepartmentId' => $departmentId,
            'search' => $search,
            'preparedBy' => $preparedBy,
            'approvedBy' => $approvedBy,
            'office' => $office,
            'departments' => Department::query()->orderBy('name')->get(),
            'rows' => $rows,
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $mode = $this->resolveMode($request);
        $departmentId = $this->resolveDepartmentId($request);
        $search = trim((string) $request->query('search', ''));
        $preparedById = $request->query('prepared_by_id');
        $approvedById = $request->query('approved_by_id');

        $range = $this->resolveRange($request, $mode);
        $rows = $this->buildRows($range['start'], $range['end'], $departmentId, $search);

        $preparedBy = $preparedById ? Employee::query()->find($preparedById) : null;
        $approvedBy = $approvedById ? Employee::query()->find($approvedById) : null;
        $office = OfficeSetting::current();

        $fontDir = storage_path('fonts');
        if (! is_dir($fontDir)) {
            mkdir($fontDir, 0o755, true);
        }

        $pdf = Pdf::loadView('reports.pdf', [
            'mode' => $mode,
            'label' => $range['label'],
            'start' => $range['start'],
            'end' => $range['end'],
            'selectedDepartmentId' => $departmentId,
            'search' => $search,
            'preparedBy' => $preparedBy,
            'approvedBy' => $approvedBy,
            'office' => $office,
            'rows' => $rows,
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('fontDir', $fontDir)
            ->setOption('fontCache', $fontDir)
            ->setOption('chroot', base_path());

        $filename = 'attendance-report-'.$range['start'].'-to-'.$range['end'].'.pdf';

        return $pdf->download($filename);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        if (ob_get_level()) {
            ob_end_clean();
        }

        $mode = $this->resolveMode($request);
        $departmentId = $this->resolveDepartmentId($request);
        $search = trim((string) $request->query('search', ''));

        $range = $this->resolveRange($request, $mode);
        $rows = $this->buildRows($range['start'], $range['end'], $departmentId, $search);

        $filename = 'attendance-report-'.$range['start'].'-to-'.$range['end'].'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // Write UTF-8 BOM so Excel/LibreOffice recognize Nepali Unicode
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Sanket No.',
                'Device PIN',
                'Full Name (EN)',
                'Full Name (नेपाली)',
                'Post / Designation',
                'Department',
                'Present Days',
                'Late Days',
                'Absent Days',
                'Leave Days',
                'Total Late Mins',
                'Total OT Mins',
                'Total Worked Hours',
            ]);

            foreach ($rows as $row) {
                $employee = $row['employee'];

                fputcsv($handle, [
                    $this->utf8($employee->sanket_number ?? ''),
                    $this->utf8($employee->emp_pin),
                    $this->utf8($employee->full_name_en ?? $employee->full_name),
                    $this->utf8($employee->full_name_ne ?? ''),
                    $this->utf8($employee->designation?->title ?? ''),
                    $this->utf8($employee->department?->name ?? ''),
                    $row['present_days'],
                    $row['late_days'],
                    $row['absent_days'],
                    $row['leave_days'],
                    $row['total_late_minutes'],
                    $row['total_overtime_minutes'],
                    $row['total_worked_hours'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Ensure a string is valid UTF-8.
     */
    private function utf8(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $str = (string) $value;

        if (mb_check_encoding($str, 'UTF-8')) {
            return $str;
        }

        return mb_convert_encoding($str, 'UTF-8', 'UTF-8');
    }
    /**
     * Build summary rows grouped by employee for the given date range.
     *
     * @return list<array<string, mixed>>
     */
    private function buildRows(string $start, string $end, ?int $departmentId, string $search): array
    {
        $employeesQuery = Employee::query()
            ->active()
            ->with(['department', 'designation'])
            ->orderBy('emp_pin');

        if ($departmentId !== null) {
            $employeesQuery->where('department_id', $departmentId);
        }

        if ($search !== '') {
            $employeesQuery->where(function ($query) use ($search): void {
                $query->where('full_name', 'like', "%{$search}%")
                    ->orWhere('full_name_en', 'like', "%{$search}%")
                    ->orWhere('full_name_ne', 'like', "%{$search}%")
                    ->orWhere('emp_pin', 'like', "%{$search}%")
                    ->orWhere('sanket_number', 'like', "%{$search}%");
            });
        }

        $employees = $employeesQuery->get();

        $attendancesByEmployee = DailyAttendance::query()
            ->whereIn('employee_id', $employees->pluck('id'))
            ->whereBetween('attendance_date', [$start, $end])
            ->get()
            ->groupBy('employee_id');

        return $employees->map(function (Employee $employee) use ($attendancesByEmployee): array {
            $records = $attendancesByEmployee->get($employee->id, collect());

            $presentDays = $records->where('status', AttendanceStatus::Present)->count();
            $lateDays = $records->where('status', AttendanceStatus::Late)->count();
            $absentDays = $records->where('status', AttendanceStatus::Absent)->count();
            $leaveDays = $records->where('status', AttendanceStatus::Leave)->count();
            $totalLateMinutes = (int) $records->sum('late_minutes');
            $totalOvertimeMinutes = (int) $records->sum('overtime_minutes');
            $totalWorkedMinutes = (int) $records->sum('worked_minutes');

            return [
                'employee' => $employee,
                'present_days' => $presentDays,
                'late_days' => $lateDays,
                'absent_days' => $absentDays,
                'leave_days' => $leaveDays,
                'total_late_minutes' => $totalLateMinutes,
                'total_overtime_minutes' => $totalOvertimeMinutes,
                'total_worked_minutes' => $totalWorkedMinutes,
                'total_worked_hours' => sprintf('%02d:%02d', intdiv($totalWorkedMinutes, 60), $totalWorkedMinutes % 60),
            ];
        })->values()->all();
    }

    private function resolveMode(Request $request): string
    {
        $mode = trim((string) $request->query('mode', 'daily'));

        return in_array($mode, ['daily', 'monthly', 'yearly', 'custom'], true) ? $mode : 'daily';
    }

    private function resolveDepartmentId(Request $request): ?int
    {
        $rawDepartment = $request->query('department_id');

        return is_numeric($rawDepartment) ? (int) $rawDepartment : null;
    }

    /**
     * @return array{start: string, end: string, label: string}
     */
    private function resolveRange(Request $request, string $mode): array
    {
        return match ($mode) {
            'monthly' => $this->monthlyRange($request->query('month')),
            'yearly' => $this->yearlyRange($request->query('year')),
            'custom' => $this->customRange($request->query('start_date'), $request->query('end_date')),
            default => $this->dailyRange($request->query('date')),
        };
    }

    private function dailyRange(?string $date): array
    {
        $target = $date ? CarbonImmutable::createFromFormat('Y-m-d', $date) : today();
        $target = $target ?: today();

        return [
            'start' => $target->toDateString(),
            'end' => $target->toDateString(),
            'label' => $target->format('d M, Y'),
        ];
    }

    private function monthlyRange(?string $month): array
    {
        $target = $month ? CarbonImmutable::createFromFormat('Y-m', $month) : now();
        $target = $target ?: now();

        return [
            'start' => $target->startOfMonth()->toDateString(),
            'end' => $target->endOfMonth()->toDateString(),
            'label' => $target->format('F Y'),
        ];
    }

    private function yearlyRange(?string $year): array
    {
        $target = $year ? CarbonImmutable::createFromFormat('Y', $year) : now();
        $target = $target ?: now();

        return [
            'start' => $target->startOfYear()->toDateString(),
            'end' => $target->endOfYear()->toDateString(),
            'label' => $target->format('Y'),
        ];
    }

    private function customRange(?string $start, ?string $end): array
    {
        $startDate = $start ? CarbonImmutable::createFromFormat('Y-m-d', $start) : today();
        $startDate = $startDate ?: today();

        $endDate = $end ? CarbonImmutable::createFromFormat('Y-m-d', $end) : $startDate;
        $endDate = $endDate ?: $startDate;

        if ($endDate->lessThan($startDate)) {
            $endDate = $startDate;
        }

        return [
            'start' => $startDate->toDateString(),
            'end' => $endDate->toDateString(),
            'label' => $startDate->format('d M, Y').' &ndash; '.$endDate->format('d M, Y'),
        ];
    }
}
