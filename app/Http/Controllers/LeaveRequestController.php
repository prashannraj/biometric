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
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $startDate = CarbonImmutable::parse($validated['start_date'])->startOfDay();
        $endDate = CarbonImmutable::parse($validated['end_date'])->startOfDay();
        $totalDays = (int) $startDate->diffInDays($endDate) + 1;

        LeaveRequest::query()->create([
            'employee_id' => (int) $validated['employee_id'],
            'leave_category_id' => (int) $validated['leave_category_id'],
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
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
}
