<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\DailyAttendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Shift;
use App\Services\AttendanceCalculatorService;
use App\Support\BikramSambat;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceCalculatorService $attendanceCalculator,
    ) {}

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

        $selectedBs = BikramSambat::fromAd($selectedDate);

        return view('attendance.daily', [
            'dailyAttendances' => $query->get(),
            'departments' => Department::query()->orderBy('name')->get(),
            'statuses' => AttendanceStatus::cases(),
            'selectedDate' => $selectedDate,
            'selectedDateLabel' => BikramSambat::formatAdToBs($selectedDate) ?? $selectedDate,
            'bsDate' => BikramSambat::toBsString($selectedDate),
            'bsYear' => $selectedBs['year'] ?? null,
            'bsMonth' => $selectedBs['month'] ?? null,
            'bsDay' => $selectedBs['day'] ?? null,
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

        $bsDate = BikramSambat::toBsString($selectedDate) ?? $selectedDate;
        $periodLabel = BikramSambat::formatAdToBs($selectedDate) ?? $selectedDate;

        $filename = "daily-attendance-{$bsDate}.csv";

        return response()->streamDownload(function () use ($records, $selectedDate, $periodLabel): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // Write UTF-8 BOM so Excel/LibreOffice recognize Nepali Unicode
            fwrite($handle, "\xEF\xBB\xBF");

            // Period header (Bikram Sambat only).
            fputcsv($handle, ['Period', $periodLabel]);
            fputcsv($handle, []);

            fputcsv($handle, [
                'Date (BS)',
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
                $adDate = $record->attendance_date?->toDateString() ?? $selectedDate;

                fputcsv($handle, [
                    $this->utf8(BikramSambat::toBsString($adDate) ?? $adDate),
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
     * Resolve the selected day as a Gregorian (AD) Y-m-d string.
     *
     * The UI submits Bikram Sambat values (`bs_year`/`bs_month`/`bs_day` dropdowns or a
     * single `bs_date`), which are converted to AD here. A legacy AD `date` parameter is
     * still honoured so existing links/redirects keep working.
     */
    protected function resolveSelectedDate(Request $request): string
    {
        $bsDate = trim((string) $request->query('bs_date', ''));

        if ($bsDate !== '') {
            $ad = BikramSambat::parseDate($bsDate);

            if ($ad !== null) {
                return $ad->toDateString();
            }
        }

        if ($request->filled('bs_year')) {
            $ad = BikramSambat::fromParts(
                $request->query('bs_year'),
                $request->query('bs_month', 1),
                $request->query('bs_day', 1),
            );

            if ($ad !== null) {
                return $ad->toDateString();
            }
        }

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

    /** Update a daily attendance record manually (Super Admin / authorized Admin). */
    public function update(Request $request, DailyAttendance $dailyAttendance): RedirectResponse
    {
        if (! $request->user()?->can('edit_attendance')) {
            abort(403, 'Unauthorized: Super Admin access required.');
        }

        // Convert BS date parts (attendance_year/attendance_month/attendance_day) to Gregorian Y-m-d
        if ($request->filled('attendance_year')) {
            $ad = BikramSambat::fromParts(
                $request->input('attendance_year'),
                $request->input('attendance_month', 1),
                $request->input('attendance_day', 1),
            );
            if ($ad !== null) {
                $request->merge(['attendance_date' => $ad->toDateString()]);
            }
        }

        // Normalize time inputs: handle datetime-local (T separator), 12-hour AM/PM, slash-separated dates
        foreach (['first_in', 'last_out'] as $field) {
            $value = $request->input($field);
            if (is_string($value)) {
                $v = trim($value);
                // Replace T with space for datetime-local
                $v = str_replace('T', ' ', $v);
                // Convert 12-hour AM/PM to 24-hour: e.g., "09:05 AM" -> "09:05", "12:30 PM" -> "12:30", "12:30 AM" -> "00:30"
                if (preg_match('/^(\d{1,2}):(\d{2})\s*(AM|PM)$/i', $v, $m)) {
                    $hour = (int) $m[1];
                    $minute = $m[2];
                    $ampm = strtoupper($m[3]);
                    if ($ampm === 'AM' && $hour === 12) {
                        $hour = 0;
                    } elseif ($ampm === 'PM' && $hour !== 12) {
                        $hour += 12;
                    }
                    $v = sprintf('%02d:%02d', $hour, $minute);
                }
                // Replace slash-separated dates (e.g., 12/07/2026) with dashes
                $v = str_replace('/', '-', $v);
                // Collapse multiple spaces
                $v = preg_replace('/\s+/', ' ', $v);
                $request->merge([$field => ($v !== '') ? $v : null]);
            }
        }

        $validated = $request->validate([
            'attendance_date' => ['required', 'date_format:Y-m-d'],
            'shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
            'first_in' => ['nullable', 'date_format:Y-m-d H:i'],
            'last_out' => ['nullable', 'date_format:Y-m-d H:i'],
            'late_minutes' => ['nullable', 'integer', 'min:0'],
            'early_leave_minutes' => ['nullable', 'integer', 'min:0'],
            'overtime_minutes' => ['nullable', 'integer', 'min:0'],
            'worked_minutes' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', 'string', 'in:Present,Late,Absent,Leave,Holiday'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $dateString = $validated['attendance_date'];

        // Prevent clobbering another record when the attendance date is moved.
        $conflict = DailyAttendance::query()
            ->where('employee_id', $dailyAttendance->employee_id)
            ->whereDate('attendance_date', $dateString)
            ->whereKeyNot($dailyAttendance->getKey())
            ->exists();

        if ($conflict) {
            return back()
                ->withErrors(['attendance_date' => 'Another attendance record already exists for this employee on the selected date.'])
                ->withInput();
        }

        $firstIn = ($validated['first_in'] ?? null) ? CarbonImmutable::parse($validated['first_in']) : null;
        $lastOut = ($validated['last_out'] ?? null) ? CarbonImmutable::parse($validated['last_out']) : null;

        // Authoritatively derive worked/late/early/overtime minutes & status from the punches
        // against the selected shift (defaulting to the employee's assigned shift). Explicitly
        // supplied values act as overrides.
        $dailyAttendance->loadMissing('employee.shift');

        if (array_key_exists('shift_id', $validated)) {
            // The form was submitted with an explicit shift choice; an empty value means "no shift".
            $shift = $validated['shift_id'] !== null
                ? Shift::query()->find($validated['shift_id'])
                : null;
        } else {
            $shift = $dailyAttendance->employee?->shift;
        }

        $metrics = $this->attendanceCalculator->calculateMetrics(
            $shift,
            $dateString,
            $firstIn,
            $lastOut,
        );

        $resolveMinutes = static fn (int|string|null $submitted, int $computed): int => ($submitted === null || $submitted === '')
            ? $computed
            : (int) $submitted;

        // Respect an explicit Leave/Holiday/Absent; otherwise derive Late vs Present from the shift,
        // and fall back to Absent when there is no check-in at all.
        $status = $validated['status'];
        if (! in_array($status, ['Absent', 'Leave', 'Holiday'], true)) {
            $status = $firstIn === null ? 'Absent' : $metrics['status']->value;
        }

        $dailyAttendance->update([
            'attendance_date' => $dateString,
            'first_in' => $firstIn,
            'last_out' => $lastOut,
            'late_minutes' => $resolveMinutes($validated['late_minutes'] ?? null, $metrics['late_minutes']),
            'early_leave_minutes' => $resolveMinutes($validated['early_leave_minutes'] ?? null, $metrics['early_leave_minutes']),
            'overtime_minutes' => $resolveMinutes($validated['overtime_minutes'] ?? null, $metrics['overtime_minutes']),
            'worked_minutes' => $resolveMinutes($validated['worked_minutes'] ?? null, $metrics['worked_minutes']),
            'status' => $status,
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return redirect()
            ->route('attendance.daily', ['date' => $dailyAttendance->attendance_date?->toDateString() ?? $dateString])
            ->with('status', "Attendance updated for {$dailyAttendance->employee->full_name} on {$dateString}.");
    }

    /** Show the form for creating a new daily attendance record (Super Admin only). */
    public function create(): View
    {
        if (! auth()->user()?->can('edit_attendance')) {
            abort(403, 'Unauthorized: Super Admin access required.');
        }

        $employees = Employee::query()->orderBy('full_name')->get();
        $shifts = Shift::query()->orderBy('name')->get();

        return view('attendance.create', [
            'employees' => $employees,
            'shifts' => $shifts,
            'statuses' => AttendanceStatus::cases(),
        ]);
    }

    /** Store a new daily attendance record (Super Admin only). */
    public function store(Request $request): RedirectResponse
    {
        if (! auth()->user()?->can('edit_attendance')) {
            abort(403, 'Unauthorized: Super Admin access required.');
        }

        // Convert BS date parts (attendance_year/attendance_month/attendance_day) to Gregorian Y-m-d
        if ($request->filled('attendance_year')) {
            $ad = BikramSambat::fromParts(
                $request->input('attendance_year'),
                $request->input('attendance_month', 1),
                $request->input('attendance_day', 1),
            );
            if ($ad !== null) {
                $request->merge(['attendance_date' => $ad->toDateString()]);
            }
        }

        // Normalize time inputs: handle datetime-local (T separator), 12-hour AM/PM, slash-separated dates
        foreach (['first_in', 'last_out'] as $field) {
            $value = $request->input($field);
            if (is_string($value)) {
                $v = trim($value);
                $v = str_replace('T', ' ', $v);
                if (preg_match('/^(\d{1,2}):(\d{2})\s*(AM|PM)$/i', $v, $m)) {
                    $hour = (int) $m[1];
                    $minute = $m[2];
                    $ampm = strtoupper($m[3]);
                    if ($ampm === 'AM' && $hour === 12) {
                        $hour = 0;
                    } elseif ($ampm === 'PM' && $hour !== 12) {
                        $hour += 12;
                    }
                    $v = sprintf('%02d:%02d', $hour, $minute);
                }
                $v = str_replace('/', '-', $v);
                $v = preg_replace('/\s+/', ' ', $v);
                $request->merge([$field => ($v !== '') ? $v : null]);
            }
        }

        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'attendance_date' => ['required', 'date_format:Y-m-d'],
            'shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
            'first_in' => ['nullable', 'date_format:Y-m-d H:i'],
            'last_out' => ['nullable', 'date_format:Y-m-d H:i'],
            'status' => ['required', 'string', 'in:Present,Late,Absent,Leave,Holiday'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        // Prevent duplicate attendance on the same date for the same employee
        $conflict = DailyAttendance::query()
            ->where('employee_id', $validated['employee_id'])
            ->whereDate('attendance_date', $validated['attendance_date'])
            ->exists();

        if ($conflict) {
            return back()
                ->withErrors(['attendance_date' => 'Another attendance record already exists for this employee on the selected date.'])
                ->withInput();
        }

        $dailyAttendance = DailyAttendance::create([
            'employee_id' => $validated['employee_id'],
            'attendance_date' => $validated['attendance_date'],
            'shift_id' => $validated['shift_id'],
            'first_in' => $validated['first_in'] ? CarbonImmutable::parse($validated['first_in']) : null,
            'last_out' => $validated['last_out'] ? CarbonImmutable::parse($validated['last_out']) : null,
            'status' => $validated['status'],
            'remarks' => $validated['remarks'] ?? null,
        ]);

        // Authoritatively derive worked/late/early/overtime minutes & status
        $dailyAttendance->loadMissing('employee.shift');

        $shift = array_key_exists('shift_id', $validated) && $validated['shift_id'] !== null
            ? Shift::query()->find($validated['shift_id'])
            : ($dailyAttendance->employee?->shift);

        $firstIn = $dailyAttendance->first_in ? CarbonImmutable::instance($dailyAttendance->first_in) : null;
        $lastOut = $dailyAttendance->last_out ? CarbonImmutable::instance($dailyAttendance->last_out) : null;

        $metrics = $this->attendanceCalculator->calculateMetrics(
            $shift,
            $validated['attendance_date'],
            $firstIn,
            $lastOut,
        );

        $resolveMinutes = static fn (int|string|null $submitted, int $computed): int => ($submitted === null || $submitted === '')
            ? $computed
            : (int) $submitted;

        $status = $validated['status'];
        if (! in_array($status, ['Absent', 'Leave', 'Holiday'], true)) {
            $status = $firstIn === null ? 'Absent' : $metrics['status']->value;
        }

        $dailyAttendance->update([
            'late_minutes' => $resolveMinutes($validated['late_minutes'] ?? null, $metrics['late_minutes']),
            'early_leave_minutes' => $resolveMinutes($validated['early_leave_minutes'] ?? null, $metrics['early_leave_minutes']),
            'overtime_minutes' => $resolveMinutes($validated['overtime_minutes'] ?? null, $metrics['overtime_minutes']),
            'worked_minutes' => $resolveMinutes($validated['worked_minutes'] ?? null, $metrics['worked_minutes']),
            'status' => $status,
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return redirect()
            ->route('attendance.daily', ['date' => $dailyAttendance->attendance_date?->toDateString()])
            ->with('status', "Attendance created for {$dailyAttendance->employee->full_name} on {$dailyAttendance->attendance_date->toDateString()}.");
    }

    /**
     * Import a monthly attendance CSV for a target month.
     *
     * Expected (flexible) columns: emp_pin / PIN / Device PIN / Sanket No., date (or day),
     * first_in / punch_in, last_out / punch_out, status, and optional late/early/overtime/worked minutes & remarks.
     */
    public function importCsv(Request $request): RedirectResponse
    {
        if (! $request->user()?->can('edit_attendance')) {
            abort(403, 'Unauthorized: Super Admin access required.');
        }

        $validated = $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt'],
            'month' => ['required', 'date_format:Y-m'],
        ]);

        $month = $validated['month'];
        $startDate = CarbonImmutable::createFromFormat('!Y-m', $month)->startOfMonth();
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

        $columns = array_map(fn ($column) => $this->normalizeHeader((string) $column), $header);

        // Index employees by PIN and Sanket number for lookups.
        $employeesByPin = Employee::query()->get()->keyBy(fn (Employee $employee) => strtolower((string) $employee->emp_pin));
        $employeesBySanket = Employee::query()
            ->whereNotNull('sanket_number')
            ->get()
            ->keyBy(fn (Employee $employee) => strtolower((string) $employee->sanket_number));

        $imported = 0;
        $created = 0;
        $updated = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $data = [];
            foreach ($columns as $index => $key) {
                if ($key === '') {
                    continue;
                }
                $data[$key] = $row[$index] ?? null;
            }

            $identifier = strtolower(trim((string) (
                $data['emp_pin'] ?? $data['pin'] ?? $data['device_pin']
                ?? $data['sanket_number'] ?? $data['sanket_no'] ?? $data['sanket'] ?? ''
            )));
            $dateValue = trim((string) ($data['date'] ?? $data['attendance_date'] ?? $data['day'] ?? ''));

            if ($identifier === '' || $dateValue === '') {
                $skipped++;
                continue;
            }

            $employee = $employeesByPin->get($identifier) ?? $employeesBySanket->get($identifier);
            if ($employee === null) {
                $skipped++;
                continue;
            }

            $date = $this->parseDate($dateValue, $startDate);
            if ($date === null || $date->lessThan($startDate) || $date->greaterThan($endDate)) {
                $skipped++;
                continue;
            }

            $firstIn = $this->parseTime($data['first_in'] ?? $data['punch_in'] ?? $data['in_time'] ?? $data['time_in'] ?? null, $date);
            $lastOut = $this->parseTime($data['last_out'] ?? $data['punch_out'] ?? $data['out_time'] ?? $data['time_out'] ?? null, $date);

            $workedMinutes = $data['worked_minutes'] ?? null;
            if (($workedMinutes === null || $workedMinutes === '') && $firstIn !== null && $lastOut !== null && $lastOut->greaterThan($firstIn)) {
                $workedMinutes = (int) $firstIn->diffInMinutes($lastOut);
            }

            // Authoritative server-side calc: derive worked minutes from day counts + shift hours
            // when no explicit worked_minutes or punch times are provided.
            if (($workedMinutes === null || $workedMinutes === '') && ($employee->shift !== null)) {
                $presentDays = (int) ($data['present_days'] ?? 0);
                $lateDays = (int) ($data['late_days'] ?? 0);
                if ($presentDays > 0 || $lateDays > 0) {
                    $shiftHours = $this->calculateShiftHoursPerDay($employee->shift);
                    $workedMinutes = (int) (($presentDays + $lateDays) * $shiftHours * 60);
                }
            }

            if ($workedMinutes === null || $workedMinutes === '') {
                $workedMinutes = 0;
            }

            $status = trim((string) ($data['status'] ?? ''));
            if (! in_array($status, ['Present', 'Late', 'Absent', 'Leave', 'Holiday'], true)) {
                $status = $firstIn !== null ? 'Present' : 'Absent';
            }

            // Match on the calendar day so re-imports update the existing row instead of
            // inserting a duplicate (the stored value serializes as a full datetime).
            $existing = DailyAttendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', $date->toDateString())
                ->first();

            $attributes = [
                'first_in' => $firstIn,
                'last_out' => $lastOut,
                'late_minutes' => (int) ($data['late_minutes'] ?? 0),
                'early_leave_minutes' => (int) ($data['early_leave_minutes'] ?? 0),
                'overtime_minutes' => (int) ($data['overtime_minutes'] ?? 0),
                'worked_minutes' => (int) ($workedMinutes ?? 0),
                'status' => $status,
                'remarks' => $data['remarks'] ?? null,
            ];

            if ($existing !== null) {
                $existing->update($attributes);
                $updated++;
            } else {
                DailyAttendance::query()->create($attributes + [
                    'employee_id' => $employee->id,
                    'attendance_date' => $date->toDateString(),
                ]);
                $created++;
            }

            $imported++;
        }

        fclose($handle);

        return redirect()
            ->route('attendance.daily', ['date' => $startDate->toDateString()])
            ->with('status', "Monthly CSV import for {$month}: {$imported} row(s) processed ({$created} created, {$updated} updated, {$skipped} skipped).");
    }

    /** Download a monthly attendance CSV template (Super Admin only). */
    public function csvTemplate(): StreamedResponse
    {
        if (! auth()->user()?->can('edit_attendance')) {
            abort(403, 'Unauthorized: Super Admin access required.');
        }

        $now = CarbonImmutable::now();
        $month = $now->format('m');    // Numeric month (01-12), matches app's Y-m month param
        $year = $now->format('Y');     // 4-digit Gregorian year

        $employees = Employee::query()->active()->orderBy('emp_pin')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="monthly-attendance-template.csv"',
        ];

        $callback = function () use ($month, $year, $employees): string {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel/LibreOffice

            // Header row
            fputcsv($handle, [
                'Employee PIN',
                'Employee Name (EN)',
                'Employee Name (Ne)',
                'Month',
                'Year',
                'Present Days',
                'Late Days',
                'Absent Days',
                'Leave Days',
                'Shift Hours/Day',
                'Total Worked Hours',
                'Remarks',
            ]);

            $row = 2; // First data row is row 2 (row 1 = header)
            foreach ($employees as $employee) {
                $shift = $employee->shift;
                $shiftHours = $shift !== null
                    ? $this->calculateShiftHoursPerDay($shift)
                    : 8.0;

                $fullNameEn = (string) ($employee->full_name_en ?? $employee->full_name ?? '');
                $fullNameNe = (string) ($employee->full_name_ne ?? '');

                // Excel formula: =(Present Days + Late Days) * Shift Hours/Day
                // Columns: A=PIN, B=Name EN, C=Name Ne, D=Month, E=Year, F=Present, G=Late, H=Absent, I=Leave, J=Shift Hrs, K=Total Worked Hrs, L=Remarks
                $formula = sprintf('=(F%d+G%d)*J%d', $row, $row, $row);

                fputcsv($handle, [
                    $employee->emp_pin,
                    $fullNameEn,
                    $fullNameNe,
                    $month,
                    $year,
                    '', // Present Days - blank for user to fill
                    '', // Late Days
                    '', // Absent Days
                    '', // Leave Days
                    $shiftHours,
                    $formula,
                    '', // Remarks
                ]);

                $row++;
            }

            fclose($handle);

            return '';
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Calculate working hours per day from a shift's start/end times.
     *
     * @return float Hours per day (e.g., 8.0 for a 09:00-17:00 shift)
     */
    private function calculateShiftHoursPerDay(?Shift $shift): float
    {
        if ($shift === null) {
            return 8.0;
        }

        $start = CarbonImmutable::parse('2000-01-01 ' . $shift->start_time);
        $end = CarbonImmutable::parse('2000-01-01 ' . $shift->end_time);

        if ($end->lessThanOrEqualTo($start)) {
            $end = $end->addDay();
        }

        return (float) $start->diffInMinutes($end) / 60.0;
    }

    /**
     * Normalize a CSV header cell into a snake_case lookup key (strips UTF-8 BOM).
     */
    private function normalizeHeader(string $column): string
    {
        $column = preg_replace('/^\xEF\xBB\xBF/', '', $column) ?? $column;
        $column = strtolower(trim($column));
        $column = preg_replace('/[^a-z0-9]+/', '_', $column) ?? $column;

        return trim($column, '_');
    }

    /**
     * Whether every cell in the row is empty.
     *
     * @param  array<int, string|null>  $row
     */
    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * Parse a date cell, supporting full dates and bare day-of-month values.
     */
    private function parseDate(string $value, CarbonImmutable $monthAnchor): ?CarbonImmutable
    {
        $value = trim($value);

        if (preg_match('/^\d{1,2}$/', $value) === 1) {
            $day = (int) $value;
            if ($day < 1 || $day > $monthAnchor->daysInMonth) {
                return null;
            }

            return $monthAnchor->setDay($day)->startOfDay();
        }

        foreach (['Y-m-d', 'Y/m/d', 'd/m/Y', 'd-m-Y', 'm/d/Y'] as $format) {
            try {
                $parsed = CarbonImmutable::createFromFormat('!'.$format, $value);
                if ($parsed !== false && $parsed->format($format) === $value) {
                    return $parsed->startOfDay();
                }
            } catch (Throwable) {
                // try the next format
            }
        }

        try {
            return CarbonImmutable::parse($value)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Parse a time cell, supporting full datetimes and time-only values.
     */
    private function parseTime(mixed $value, CarbonImmutable $date): ?CarbonImmutable
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/\d{4}-\d{2}-\d{2}/', $raw) === 1) {
            try {
                return CarbonImmutable::parse($raw);
            } catch (Throwable) {
                return null;
            }
        }

        $normalized = strtoupper($raw);
        foreach (['H:i:s', 'H:i', 'G:i', 'G:i:s', 'g:i A', 'g:i:s A', 'g:iA'] as $format) {
            try {
                $time = CarbonImmutable::createFromFormat('!'.$format, $normalized);
                if ($time !== false) {
                    return $date->setTime((int) $time->format('H'), (int) $time->format('i'), (int) $time->format('s'));
                }
            } catch (Throwable) {
                // try the next format
            }
        }

        try {
            return CarbonImmutable::parse($date->toDateString().' '.$raw);
        } catch (Throwable) {
            return null;
        }
    }
}