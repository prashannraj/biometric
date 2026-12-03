@extends('layouts.app')

@section('title', 'Edit Attendance')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Edit Attendance Record</h1>
            <p class="text-sm text-slate-500">
                Manually adjust attendance for
                <span class="font-medium">{{ $record->employee->full_name }}</span>
                (PIN {{ $record->employee->emp_pin }}) on
                <span class="font-medium">{{ $record->attendance_date }}</span>.
            </p>
        </div>
        <a
            href="{{ route('attendance.daily', ['date' => $record->attendance_date]) }}"
            class="inline-flex items-center rounded-lg bg-slate-600 hover:bg-slate-700 px-4 py-2 text-sm font-medium text-white shadow-sm transition"
        >
            Back to Daily Report
        </a>
    </div>

    <div class="w-full overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <form method="POST" action="{{ route('attendance.update', $record) }}" class="p-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div>
                    <label for="employee" class="block text-xs font-medium text-slate-700 mb-1">Employee</label>
                    <input type="text" readonly value="{{ $record->employee->full_name }} ({{ $record->employee->emp_pin }})" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="attendance_date" class="block text-xs font-medium text-slate-700 mb-1">Date</label>
                    <input type="date" id="attendance_date" readonly value="{{ $record->attendance_date }}" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="shift_id" class="block text-xs font-medium text-slate-700 mb-1">Shift</label>
                    <select id="shift_id" name="shift_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">— None —</option>
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}" {{ $record->employee->shift_id === $shift->id ? 'selected' : '' }}>
                                {{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-xs font-medium text-slate-700 mb-1">Status</label>
                    <select id="status" name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" {{ $record->status === $status ? 'selected' : '' }}>{{ $status->value }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="first_in" class="block text-xs font-medium text-slate-700 mb-1">First In</label>
                    <input type="datetime-local" id="first_in" name="first_in" value="{{ $record->first_in?->format('Y-m-d\H:i') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="last_out" class="block text-xs font-medium text-slate-700 mb-1">Last Out</label>
                    <input type="datetime-local" id="last_out" name="last_out" value="{{ $record->last_out?->format('Y-m-d\H:i') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="late_minutes" class="block text-xs font-medium text-slate-700 mb-1">Late (minutes)</label>
                    <input type="number" id="late_minutes" name="late_minutes" value="{{ $record->late_minutes }}" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="early_leave_minutes" class="block text-xs font-medium text-slate-700 mb-1">Early Leave (minutes)</label>
                    <input type="number" id="early_leave_minutes" name="early_leave_minutes" value="{{ $record->early_leave_minutes }}" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="overtime_minutes" class="block text-xs font-medium text-slate-700 mb-1">Overtime (minutes)</label>
                    <input type="number" id="overtime_minutes" name="overtime_minutes" value="{{ $record->overtime_minutes }}" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="worked_minutes" class="block text-xs font-medium text-slate-700 mb-1">Worked (minutes)</label>
                    <input type="number" id="worked_minutes" name="worked_minutes" value="{{ $record->worked_minutes }}" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="lg:col-span-4">
                    <label for="remarks" class="block text-xs font-medium text-slate-700 mb-1">Remarks</label>
                    <textarea id="remarks" name="remarks" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('remarks', $record->remarks ?? '') }}</textarea>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <button type="submit" class="rounded-lg bg-indigo-600 hover:bg-indigo-700 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
@endsection