<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\DailyAttendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Shift;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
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
        if (ob_get_level()) {
            ob_end_clean();
        }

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

            // Write UTF-8 BOM so Excel/LibreOffice recognize Nepali Unicode
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Date',
                'Sanket No.',
                'EMP PIN',
                'Full Name (EN)',
                'Full Name (नेपाली)',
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
                    $this->utf8($record->attendance_date?->toDateString() ?? $selectedDate),
                    $this->utf8($record->employee?->sanket_number ?? ''),
                    $this->utf8($record->employee?->emp_pin ?? ''),
                    $this->utf8($record->employee?->full_name_en ?? $record->employee?->full_name ?? ''),
                    $this->utf8($record->employee?->full_name_ne ?? ''),
                    $this->utf8($record->employee?->designation?->title ?? ''),
                    $this->utf8($record->employee?->department?->name ?? ''),
                    $this->utf8($record->employee?->shift?->name ?? ''),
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
     * Resolve the selected date from the request.
     *
     * If a valid 'date' query parameter is provided, it will be parsed and returned.
     * Otherwise, today's date is returned as the default.
     */
    protected function resolveSelectedDate(Request $request): string
    {
        $trimmed = trim((string) $request->query('date', ''));

        if ($trimmed === '') {
            return today()->toDateString();
        }

        try {
            $parsed = CarbonImmutable::createFromFormat('Y-m-d', $trimmed);

            return $parsed !== false ? $parsed->toDateString() : today()->toDateString();
        } catch (Throwable) {
            return today()->toDateString();
        }
    }

    /** Show the manual attendance edit form for a daily attendance record. */
    public function edit(DailyAttendance $dailyAttendance): View
    {
        $dailyAttendance->load(['employee.department', 'employee.designation', 'employee.shift']);
        $shifts = Shift::query()->orderBy('name')->get();

        return view('attendance.edit', [
            'record' => $dailyAttendance,
            'shifts' => $shifts,
            'departments' => Department::query()->orderBy('name')->get(),
            'statuses' => AttendanceStatus::cases(),
        ]);
    }

    /** Update a daily attendance record manually (Super Admin only). */
    public function update(Request $request, DailyAttendance $dailyAttendance): RedirectResponse
    {
        if (! auth()->user()?->can('edit_attendance')) {
            return back()->withErrors(['attendance' => 'Unauthorized: Super Admin access required.']);
        }

        $validated = $request->validate([
            'first_in' => ['nullable', 'date_format:Y-m-d H:i'],
            'last_out' => ['nullable', 'date_format:Y-m-d H:i'],
            'late_minutes' => ['nullable', 'integer', 'min:0'],
            'early_leave_minutes' => ['nullable', 'integer', 'min:0'],
            'overtime_minutes' => ['nullable', 'integer', 'min:0'],
            'worked_minutes' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', 'string', 'in:Present,Late,Absent,Leave,Holiday'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $dailyAttendance->update([
            'first_in' => $validated['first_in'] ?? null,
            'last_out' => $validated['last_out'] ?? null,
            'late_minutes' => $validated['late_minutes'] ?? 0,
            'early_leave_minutes' => $validated['early_leave_minutes'] ?? 0,
            'overtime_minutes' => $validated['overtime_minutes'] ?? 0,
            'worked_minutes' => $validated['worked_minutes'] ?? 0,
            'status' => $validated['status'],
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return redirect()
            ->route('attendance.daily', ['date' => $dailyAttendance->attendance_date])
            ->with('status', "Attendance updated for {$dailyAttendance->employee->full_name} on {$dailyAttendance->attendance_date}.");
    }

    /** Import monthly attendance CSV for a target month. */
    public function importCsv(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt'],
            'month' => ['required', 'date_format:Y-m'],
        ]);

        $month = $validated['month'];
        $startDate = CarbonImmutable::createFromFormat('Y-m', $month)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['csv_file' => 'Unable to read uploaded file.']);
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            return back()->withErrors(['csv_file' => 'CSV file is empty.']);
        }

        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($header, $row);
            if ($data === false) {
                continue;
            }

            $empPin = trim($data['emp_pin'] ?? $data['PIN'] ?? $data['Device PIN'] ?? '');
            $dateStr = trim($data['date'] ?? $data['attendance_date'] ?? '');
            $firstIn = trim($data['first_in'] ?? $data['punch_in'] ?? '');
            $lastOut = trim($data['last_out'] ?? $data['punch_out'] ?? '');
            $status = trim($data['status'] ?? 'Present');

            if ($empPin === '' || $dateStr === '') {
                $skipped++;
                continue;
            }

            $date = CarbonImmutable::createFromFormat('Y-m-d', $dateStr);
            if ($date === null || $date->lessThan($startDate) || $date->greaterThan($endDate)) {
                $skipped++;
                continue;
            }

            $employee = Employee::query()->where('emp_pin', $empPin)->first();
            if ($employee === null) {
                $skipped++;
                continue;
            }

            $firstInDt = $firstIn !== '' ? CarbonImmutable::createFromFormat('Y-m-d H:i', $date->toDateString().' '.$firstIn) : null;
            $lastOutDt = $lastOut !== '' ? CarbonImmutable::createFromFormat('Y-m-d H:i', $date->toDateString().' '.$lastOut) : null;

            DailyAttendance::query()->updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'attendance_date' => $date->toDateString(),
                ],
                [
                    'first_in' => $firstInDt,
                    'last_out' => $lastOutDt,
                    'late_minutes' => (int) ($data['late_minutes'] ?? 0),
                    'early_leave_minutes' => (int) ($data['early_leave_minutes'] ?? 0),
                    'overtime_minutes' => (int) ($data['overtime_minutes'] ?? 0),
                    'worked_minutes' => (int) ($data['worked_minutes'] ?? 0),
                    'status' => in_array($status, ['Present', 'Late', 'Absent', 'Leave', 'Holiday']) ? $status : 'Present',
                    'remarks' => $data['remarks'] ?? null,
                ]
            );

            $imported++;
        }

        fclose($handle);

        return redirect()
            ->route('attendance.daily', ['date' => $startDate->toDateString()])
            ->with('status', "CSV import complete: {$imported} record(s) imported, {$skipped} record(s) skipped.");
    }
}