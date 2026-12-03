@extends('layouts.app')

@section('title', 'Attendance Reports')

@section('content')
    <div class="mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Attendance Reports</h1>
                <p class="text-sm text-slate-500">Multi-period attendance summary with department, search, CSV/PDF export, and printable signatory report.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('reports.export-csv', array_filter([
                        'mode' => $mode,
                        'date' => $selectedDate,
                        'month' => $selectedMonth,
                        'year' => $selectedYear,
                        'start_date' => $selectedStartDate,
                        'end_date' => $selectedEndDate,
                        'department_id' => $selectedDepartmentId,
                        'search' => $search,
                    ])) }}"
                    class="inline-flex items-center rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition"
                >
                    Export CSV
                </a>
                <a
                    href="{{ route('reports.export-pdf', array_filter([
                        'mode' => $mode,
                        'date' => $selectedDate,
                        'month' => $selectedMonth,
                        'year' => $selectedYear,
                        'start_date' => $selectedStartDate,
                        'end_date' => $selectedEndDate,
                        'department_id' => $selectedDepartmentId,
                        'search' => $search,
                        'prepared_by_id' => $preparedById,
                        'approved_by_id' => $approvedById,
                    ])) }}"
                    class="inline-flex items-center rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition"
                    onclick="window.open(this.href, '_blank'); return false;"
                >
                    Export PDF
                </a>
                <a
                    href="{{ route('reports.print', array_filter([
                        'mode' => $mode,
                        'date' => $selectedDate,
                        'month' => $selectedMonth,
                        'year' => $selectedYear,
                        'start_date' => $selectedStartDate,
                        'end_date' => $selectedEndDate,
                        'department_id' => $selectedDepartmentId,
                        'search' => $search,
                        'prepared_by_id' => $preparedById,
                        'approved_by_id' => $approvedById,
                    ])) }}"
                    class="inline-flex items-center rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition"
                    onclick="window.open(this.href, '_blank'); return false;"
                >
                    Print Report
                </a>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                    <label for="mode" class="text-xs font-medium text-slate-700 sm:mr-2">Mode</label>
                    <select id="mode" name="mode" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        <option value="daily" {{ $mode === 'daily' ? 'selected' : '' }}>Daily</option>
                        <option value="monthly" {{ $mode === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="yearly" {{ $mode === 'yearly' ? 'selected' : '' }}>Yearly</option>
                        <option value="custom" {{ $mode === 'custom' ? 'selected' : '' }}>Custom Range</option>
                    </select>
                </div>
                    <div>
                    <label class="text-xs font-medium text-slate-700">{{ $mode === 'daily' ? 'Date' : ($mode === 'monthly' ? 'Month' : ($mode === 'yearly' ? 'Year' : 'Start Date')) }}</label>
                    @if ($mode === 'daily')
                        <input type="date" name="date" value="{{ $selectedDate ?? today()->toDateString() }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full max-w-md">
                    @elseif ($mode === 'monthly')
                        <input type="month" name="month" value="{{ $selectedMonth ?? now()->format('Y-m') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full max-w-md">
                    @elseif ($mode === 'yearly')
                        <input type="number" name="year" min="1900" max="2100" value="{{ $selectedYear ?? now()->format('Y') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full max-w-md">
                    @else
                        <input type="date" name="start_date" value="{{ $selectedStartDate ?? old('start_date') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full max-w-md">
                        <span class="text-xs text-slate-400">to</span>
                        <input type="date" name="end_date" value="{{ $selectedEndDate ?? old('end_date') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full max-w-md">
                    @endif
                </div>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                        <label for="department_id" class="text-xs font-medium text-slate-700 sm:mr-2">Department</label>
                        <select id="department_id" name="department_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm flex-1 min-w-0">
                            <option value="">All Departments</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" {{ $selectedDepartmentId === $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                        <label for="search" class="text-xs font-medium text-slate-700 sm:mr-2">Search</label>
                        <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Name, PIN, or Sanket No..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm flex-1 min-w-0">
                        <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 px-4 py-1.5 text-sm font-medium text-white">Generate</button>
                    </div>
                </form>

                {{-- Signatory dropdowns --}}
                <form method="GET" action="{{ route('reports.index') }}" class="px-6 py-3 border-b border-slate-200 flex flex-wrap items-center gap-3 bg-slate-50 mt-4">
                    <input type="hidden" name="mode" value="{{ $mode }}">
                    <input type="hidden" name="{{ $mode === 'daily' ? 'date' : ($mode === 'monthly' ? 'month' : ($mode === 'yearly' ? 'year' : 'start_date')) }}" value="{{ $mode === 'daily' ? $selectedDate : ($mode === 'monthly' ? $selectedMonth : ($mode === 'yearly' ? $selectedYear : $selectedStartDate)) }}">
                    @if ($mode === 'custom')
                        <input type="hidden" name="end_date" value="{{ $selectedEndDate }}">
                    @endif
                    <input type="hidden" name="department_id" value="{{ $selectedDepartmentId ?? '' }}">
                    <input type="hidden" name="search" value="{{ $search }}">

                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Signatories</span>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end mt-4">
                    <div class="flex items-center gap-2">
                        <label class="text-xs text-slate-700">Prepared By (तयार गर्ने)</label>
                    <select name="prepared_by_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full max-w-md">
                        <option value="">— Select —</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" {{ $preparedById == $employee->id ? 'selected' : '' }}>
                                {{ $employee->full_name }} · {{ $employee->designation?->title ?? '—' }} · {{ $employee->sanket_number ?? '—' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <label class="text-xs text-slate-700">Approved By (स्वीकृत गर्ने)</label>
                    <select name="approved_by_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full max-w-md">
                        <option value="">— Select —</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" {{ $approvedById == $employee->id ? 'selected' : '' }}>
                                {{ $employee->full_name }} · {{ $employee->designation?->title ?? '—' }} · {{ $employee->sanket_number ?? '—' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <button type="submit" class="rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-1.5 text-sm font-medium text-white">Update Signatories</button>
                </div>
            </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-2 whitespace-nowrap">Sanket No.</th>
                            <th class="px-3 py-2 whitespace-nowrap">Device PIN</th>
                            <th class="px-3 py-2 whitespace-nowrap">Full Name</th>
                            <th class="px-3 py-2 whitespace-nowrap">Post / Designation</th>
                            <th class="px-3 py-2 whitespace-nowrap">Department</th>
                            <th class="px-3 py-2 whitespace-nowrap text-center">Present</th>
                            <th class="px-3 py-2 whitespace-nowrap text-center">Late</th>
                            <th class="px-3 py-2 whitespace-nowrap text-center">Absent</th>
                            <th class="px-3 py-2 whitespace-nowrap text-center">Leave</th>
                            <th class="px-3 py-2 whitespace-nowrap text-right">Late Mins</th>
                            <th class="px-3 py-2 whitespace-nowrap text-right">OT Mins</th>
                            <th class="px-3 py-2 whitespace-nowrap text-right">Worked Hours</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($rows as $row)
                            @php($emp = $row['employee'])
                            <tr>
                                <td class="px-3 py-2.5 text-xs sm:text-sm font-mono text-slate-600 whitespace-nowrap">{{ $emp->sanket_number ?? '—' }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm font-mono font-medium text-slate-900 whitespace-nowrap">{{ $emp->emp_pin }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm font-medium text-slate-900 whitespace-nowrap">{{ $emp->full_name }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-slate-600 whitespace-nowrap">{{ $emp->designation?->title ?? '—' }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-slate-600 whitespace-nowrap">{{ $emp->department?->name ?? '—' }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-center font-semibold text-emerald-700 whitespace-nowrap">{{ $row['present_days'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-center font-semibold text-amber-600 whitespace-nowrap">{{ $row['late_days'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-center font-semibold text-rose-600 whitespace-nowrap">{{ $row['absent_days'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-center font-semibold text-sky-600 whitespace-nowrap">{{ $row['leave_days'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-right font-medium text-slate-700 whitespace-nowrap">{{ $row['total_late_minutes'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm text-right font-medium text-slate-700 whitespace-nowrap">{{ $row['total_overtime_minutes'] }}</td>
                                <td class="px-3 py-2.5 text-xs sm:text-sm font-mono font-semibold text-slate-900 whitespace-nowrap">{{ $row['total_worked_hours'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="px-3 py-2 text-center text-slate-500 whitespace-nowrap">No attendance records found for the selected period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-3 border-t border-slate-200 text-xs text-slate-500">
                Period: <strong>{{ $label }}</strong>
                @if ($search)
                    · Search: <strong>{{ $search }}</strong>
                @endif
                @if ($selectedDepartmentId)
                    · Department filter applied
                @endif
            </div>
        </div>
    </div>

    {{-- Print-only signatories info (hidden on screen, shown in print) --}}
    @if (request()->wantsDownload || false)
    @else
    <style>
        @media print {
            .print-signatories-block {
                visibility: visible !important;
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                z-index: 1000;
            }
            body *:not(.print-signatories-block) {
                visibility: hidden !important;
            }
            .main-content:not(.print-signatories-block) {
                visibility: visible !important;
            }
        }
    </style>
    @endif
</div>
@endsection
