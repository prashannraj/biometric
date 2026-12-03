@extends('layouts.app')

@section('title', 'Daily Attendance')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Daily Attendance Report</h1>
            <p class="text-sm text-slate-500">Attendance summary calculated for {{ $selectedDate }}.</p>
        </div>
        <a
            href="{{ route('attendance.export', ['date' => $selectedDate]) }}"
            class="inline-flex items-center rounded-lg bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition"
        >
            Export Daily CSV
        </a>
    </div>

    <div class="w-full overflow-x-auto rounded-lg border border-slate-200 bg-white mt-4">
        <div class="px-6 py-4 border-b border-slate-200">
            <form method="GET" action="{{ route('attendance.daily') }}" class="flex flex-wrap items-center gap-3">
                <input type="date" name="date" value="{{ $selectedDate }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <select name="department_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full max-w-md">
                    <option value="">All Departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected($selectedDepartmentId === $department->id)
                            >{{ $department->name }}</option
                        >
                    @endforeach
                </select>
                <select name="status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm w-full max-w-md">
                    <option value="">All Statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)
                            >{{ $status->value }}</option
                        >
                    @endforeach
                </select>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Name, PIN, or Sanket No..."
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm flex-1 min-w-0"
                >
                <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 px-4 py-1.5 text-sm font-medium text-white">Filter</button>
            </form>
        </div>
        <div class="w-full overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm whitespace-nowrap">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">PIN / Sanket</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Employee</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Department / Post</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">First In</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Last Out</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Late</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Early Leave</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Overtime</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Worked</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($dailyAttendances as $record)
                        @php
                            $badgeClass = match ($record->status->value) {
                                'Present' => 'bg-emerald-50 text-emerald-700',
                                'Late' => 'bg-amber-50 text-amber-700',
                                'Leave' => 'bg-sky-50 text-sky-700',
                                'Holiday' => 'bg-purple-50 text-purple-700',
                                default => 'bg-rose-50 text-rose-700',
                            };
                        @endphp
                        <tr>
                            <td class="px-4 py-3 font-mono">
                                <div class="font-medium text-slate-900">{{ $record->employee?->emp_pin ?? '—' }}</div>
                                <div class="text-xs text-slate-400">{{ $record->employee?->sanket_number ?? '—' }}</div>
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $record->employee?->full_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">
                                <div>{{ $record->employee?->department?->name ?? '—' }}</div>
                                <div class="text-xs text-slate-400">{{ $record->employee?->designation?->title ?? '—' }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-slate-700">{{ $record->first_in?->format('H:i:s') ?? '—' }}</td>
                            <td class="px-4 py-3 font-mono text-slate-700">{{ $record->last_out?->format('H:i:s') ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $record->late_minutes }}m</td>
                            <td class="px-4 py-3 text-slate-600">{{ $record->early_leave_minutes }}m</td>
                            <td class="px-4 py-3 text-slate-600">{{ $record->overtime_minutes }}m</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $record->worked_minutes }}m</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeClass }}">
                                    {{ $record->status->value }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-8 text-center text-slate-500">No daily attendance records found for {{ $selectedDate }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
