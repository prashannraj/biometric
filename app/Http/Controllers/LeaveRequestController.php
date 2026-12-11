<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Models\AttendanceLog;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\LeaveCategory;
use App\Models\LeaveRequest;
use App\Support\BikramSambat;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    /**
     * Display leave applications and management actions.
     */
    public function index(Request $request): View
    {
        $statusFilter = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $query = LeaveRequest::query()
            ->with(['employee.department', 'leaveCategory', 'approver'])
            ->orderByDesc('id');

        if ($statusFilter !== '' && LeaveRequestStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->whereHas('employee', static function ($employeeQuery) use ($search): void {
                $employeeQuery->where('full_name', 'like', "%{$search}%")
                    ->orWhere('emp_pin', 'like', "%{$search}%")
                    ->orWhere('sanket_number', 'like', "%{$search}%");
            });
        }

        return view('leaves.index', [
            'leaveRequests' => $query->get(),
            'employees' => Employee::query()->active()->orderBy('emp_pin')->get(),
            'leaveCategories' => LeaveCategory::query()->orderBy('name')->get(),
            'statuses' => LeaveRequestStatus::cases(),
            'selectedStatus' => $statusFilter,
            'search' => $search,
        ]);
    }

    /**
     * Submit a new leave request for an employee.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'leave_category_id' => ['required', 'integer', 'exists:leave_categories,id'],
            'start_date' => ['nullable', 'regex:/^\d{4}-\d{2}-\d{2}$/'],
            'end_date' => ['nullable', 'regex:/^\d{4}-\d{2}-\d{2}$/'],
            'bs_start' => ['nullable', 'required_without_all:start_date,bs_start_year', 'regex:/^\d{4}-\d{2}-\d{2}$/'],
            'bs_start_year' => ['nullable', 'required_without_all:start_date,bs_start', 'integer', 'min:'.BikramSambat::MIN_YEAR, 'max:'.BikramSambat::MAX_YEAR],
            'bs_start_month' => ['nullable', 'required_without_all:start_date,bs_start', 'integer', 'min:1', 'max:12'],
            'bs_start_day' => ['nullable', 'required_without_all:start_date,bs_start', 'integer', 'min:1', 'max:32'],
            'bs_end' => ['nullable', 'required_without_all:end_date,bs_end_year', 'regex:/^\d{4}-\d{2}-\d{2}$/'],
            'bs_end_year' => ['nullable', 'required_without_all:end_date,bs_end', 'integer', 'min:'.BikramSambat::MIN_YEAR, 'max:'.BikramSambat::MAX_YEAR],
            'bs_end_month' => ['nullable', 'required_without_all:end_date,bs_end', 'integer', 'min:1', 'max:12'],
            'bs_end_day' => ['nullable', 'required_without_all:end_date,bs_end', 'integer', 'min:1', 'max:32'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $startAd = $this->toAdDate($validated, 'start_date', 'bs_start');
        $endAd = $this->toAdDate($validated, 'end_date', 'bs_end');

        // Validate that both dates are valid BS dates
        if ($startAd === null || $endAd === null) {
            return back()
                ->withErrors(['date' => 'Invalid Bikram Sambat date selected.'])
                ->withInput();
        }

        // Validate start_date <= end_date using AD dates
        if ($endAd->lessThan($startAd)) {
            return back()
                ->withErrors(['date' => 'End date must be after or equal to start date.'])
                ->withInput();
        }

        $totalDays = (int) $startAd->diffInDays($endAd) + 1;

        LeaveRequest::query()->create([
            'employee_id' => (int) $validated['employee_id'],
            'leave_category_id' => (int) $validated['leave_category_id'],
            'start_date' => $startAd->toDateString(),
            'end_date' => $endAd->toDateString(),
            'total_days' => $totalDays,
            'reason' => isset($validated['reason']) ? trim($validated['reason']) : null,
            'status' => LeaveRequestStatus::Pending,
        ]);

        return redirect()
            ->route('leaves.index')
            ->with('status', "Leave request submitted for {$totalDays} day(s).");
    }

    /**
     * Approve a pending leave request and mark uncovered dates as Leave in daily_attendances.
     */
    public function approve(LeaveRequest $leaveRequest): RedirectResponse
    {
        if ($leaveRequest->status !== LeaveRequestStatus::Pending) {
            return redirect()
                ->route('leaves.index')
                ->with('status', 'This leave request has already been processed.');
        }

        $markedDays = DB::transaction(function () use ($leaveRequest): int {
            $leaveRequest->update([
                'status' => LeaveRequestStatus::Approved,
                'approved_by' => Auth::id(),
            ]);

            $employee = $leaveRequest->employee;
            $period = CarbonPeriod::create($leaveRequest->start_date, $leaveRequest->end_date);
            $count = 0;

            foreach ($period as $date) {
                $dateString = $date->format('Y-m-d');

                $hasPunches = AttendanceLog::query()
                    ->where('emp_pin', $employee->emp_pin)
                    ->whereDate('punch_time', $dateString)
                    ->exists();

                if ($hasPunches) {
                    continue;
                }

                $daily = DailyAttendance::query()
                    ->where('employee_id', $employee->id)
                    ->whereDate('attendance_date', $dateString)
                    ->first() ?? new DailyAttendance([
                        'employee_id' => $employee->id,
                        'attendance_date' => $dateString,
                    ]);

                $daily->fill([
                    'first_in' => null,
                    'last_out' => null,
                    'late_minutes' => 0,
                    'early_leave_minutes' => 0,
                    'overtime_minutes' => 0,
                    'worked_minutes' => 0,
                    'status' => AttendanceStatus::Leave,
                ]);
                $daily->save();

                $count++;
            }

            return $count;
        });

        return redirect()
            ->route('leaves.index')
            ->with('status', "Leave request approved. Marked {$markedDays} day(s) as Leave in Daily Attendance.");
    }

    /**
     * Reject a pending leave request.
     */
    public function reject(LeaveRequest $leaveRequest): RedirectResponse
    {
        if ($leaveRequest->status !== LeaveRequestStatus::Pending) {
            return redirect()
                ->route('leaves.index')
                ->with('status', 'This leave request has already been processed.');
        }

        $leaveRequest->update([
            'status' => LeaveRequestStatus::Rejected,
            'approved_by' => Auth::id(),
        ]);

        return redirect()
            ->route('leaves.index')
            ->with('status', 'Leave request rejected.');
    }

    /**
     * Convert a submitted BS date string or year/month/day tuple to its AD date.
     *
     * @param array<string, mixed> $validated
     */
    private function toAdDate(array $validated, string $field, string $legacyPrefix): ?CarbonImmutable
    {
        $date = ! empty($validated[$field])
            ? $validated[$field]
            : ($validated[$legacyPrefix] ?? null);

        if (! empty($date)) {
            if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $date, $matches) !== 1) {
                return null;
            }

            $year = (int) $matches[1];
            $month = (int) $matches[2];
            $day = (int) $matches[3];
        } else {
            $year = (int) ($validated[$legacyPrefix.'_year'] ?? 0);
            $month = (int) ($validated[$legacyPrefix.'_month'] ?? 0);
            $day = (int) ($validated[$legacyPrefix.'_day'] ?? 0);
        }

        if (! BikramSambat::isValidDate($year, $month, $day)) {
            return null;
        }

        return BikramSambat::toAd($year, $month, $day);
    }
}
