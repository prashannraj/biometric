@extends('layouts.app')

@section('title', 'Leave Management')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Leave Management</h1>
        <p class="text-sm text-slate-500">Apply employee leave and approve or reject requests. Approved dates automatically mark Daily Attendance as Leave.</p>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        {{-- Apply Leave Form --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm self-start">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Apply Leave</h2>

            <form method="POST" action="{{ route('leaves.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="employee_id" class="block text-xs font-medium text-slate-700 mb-1">Employee *</label>
                    <select id="employee_id" name="employee_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select Employee</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>
                                {{ $employee->emp_pin }} — {{ $employee->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="leave_category_id" class="block text-xs font-medium text-slate-700 mb-1">Leave Category *</label>
                    <select id="leave_category_id" name="leave_category_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select Category</option>
                        @foreach ($leaveCategories as $category)
                            <option value="{{ $category->id }}" @selected(old('leave_category_id') == $category->id)>
                                {{ $category->name }} ({{ $category->days_per_year }} days/yr)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="start_date" class="block text-xs font-medium text-slate-700 mb-1">Start Date *</label>
                        @include('partials.bs-date-fields', [
                            'prefix' => 'start_date',
                            'id' => 'start_date',
                            'bsDate' => old('start_date') ?? old('bs_start'),
                            'bsYear' => old('bs_start_year'),
                            'bsMonth' => old('bs_start_month'),
                            'bsDay' => old('bs_start_day'),
                            'withMonth' => true,
                            'showDay' => true,
                            'required' => true,
                        ])
                    </div>
                    <div>
                        <label for="end_date" class="block text-xs font-medium text-slate-700 mb-1">End Date *</label>
                        @include('partials.bs-date-fields', [
                            'prefix' => 'end_date',
                            'id' => 'end_date',
                            'bsDate' => old('end_date') ?? old('bs_end'),
                            'bsYear' => old('bs_end_year'),
                            'bsMonth' => old('bs_end_month'),
                            'bsDay' => old('bs_end_day'),
                            'withMonth' => true,
                            'showDay' => true,
                            'required' => true,
                        ])
                    </div>
                </div>

                <div>
                    <label for="reason" class="block text-xs font-medium text-slate-700 mb-1">Reason</label>
                    <textarea id="reason" name="reason" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Optional reason...">{{ old('reason') }}</textarea>
                </div>

                <button type="submit" class="w-full rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition">
                    Submit Leave Request
                </button>
            </form>
        </div>

        {{-- Leave Requests Table --}}
        <div class="xl:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <h2 class="text-base font-semibold text-slate-900">Leave Requests</h2>
                <form method="GET" action="{{ route('leaves.index') }}" class="flex flex-wrap items-center gap-2">
                    <select name="status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        <option value="">All Statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>{{ $status->value }}</option>
                        @endforeach
                    </select>
                    <input type="search" name="search" value="{{ $search }}" placeholder="Name, PIN, Sanket..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 px-3 py-1.5 text-sm font-medium text-white">Filter</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Employee</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Dates</th>
                            <th class="px-4 py-3">Days</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($leaveRequests as $leave)
                            @php
                                $badgeClass = match ($leave->status->value) {
                                    'Approved' => 'bg-emerald-50 text-emerald-700',
                                    'Rejected' => 'bg-rose-50 text-rose-700',
                                    default => 'bg-amber-50 text-amber-700',
                                };
                            @endphp
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $leave->employee?->full_name ?? '—' }}</div>
                                    <div class="text-xs text-slate-400">PIN {{ $leave->employee?->emp_pin ?? '—' }}</div>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $leave->leaveCategory?->name ?? '—' }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-600">
                                    {{ \App\Support\BikramSambat::toNepaliDigits(\App\Support\BikramSambat::formatAdToBs($leave->start_date, true) ?? '—') }} &rarr; {{ \App\Support\BikramSambat::toNepaliDigits(\App\Support\BikramSambat::formatAdToBs($leave->end_date, true) ?? '—') }}
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ $leave->total_days }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeClass }}">
                                        {{ $leave->status->value }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if ($leave->status->value === 'Pending')
                                        <div class="inline-flex items-center gap-2">
                                            <form method="POST" action="{{ route('leaves.approve', $leave) }}">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-emerald-50 hover:bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">Approve</button>
                                            </form>
                                            <form method="POST" action="{{ route('leaves.reject', $leave) }}">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-rose-50 hover:bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-700">Reject</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400">{{ $leave->approver?->name ?? 'Processed' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-slate-500">No leave requests found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
