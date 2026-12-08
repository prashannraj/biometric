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

    @php
        $shiftOptions = $shifts->map(static fn ($shift) => [
            'id' => $shift->id,
            'name' => $shift->name,
            'start_time' => $shift->start_time,
            'end_time' => $shift->end_time,
            'grace_in_minutes' => (int) $shift->grace_in_minutes,
            'grace_out_minutes' => (int) $shift->grace_out_minutes,
            'overtime_after_minutes' => (int) $shift->overtime_after_minutes,
        ])->values()->all();

        $firstInValue = old('first_in', $record->first_in?->format('Y-m-d\TH:i'));
        $firstInValue = $firstInValue ? str_replace(' ', 'T', (string) $firstInValue) : '';

        $lastOutValue = old('last_out', $record->last_out?->format('Y-m-d\TH:i'));
        $lastOutValue = $lastOutValue ? str_replace(' ', 'T', (string) $lastOutValue) : '';
    @endphp

    <script>
        window.attendanceEditForm = function () {
            return {
                shifts: @js($shiftOptions),
                shiftId: @js((string) old('shift_id', $record->employee->shift_id)),
                attendanceDate: @js(old('attendance_date', $record->attendance_date?->toDateString())),
                firstIn: @js($firstInValue),
                lastOut: @js($lastOutValue),
                lateMinutes: @js((string) old('late_minutes', $record->late_minutes)),
                earlyLeaveMinutes: @js((string) old('early_leave_minutes', $record->early_leave_minutes)),
                overtimeMinutes: @js((string) old('overtime_minutes', $record->overtime_minutes)),
                workedMinutes: @js((string) old('worked_minutes', $record->worked_minutes)),
                status: @js(old('status', $record->status->value)),
                get selectedShift() {
                    return this.shifts.find((shift) => String(shift.id) === String(this.shiftId)) ?? null;
                },
                get computed() {
                    const firstIn = this.firstIn ? new Date(this.firstIn) : null;
                    const lastOut = this.lastOut ? new Date(this.lastOut) : null;

                    let worked = 0;
                    if (firstIn && lastOut && lastOut > firstIn) {
                        worked = Math.round((lastOut - firstIn) / 60000);
                    }

                    const shift = this.selectedShift;
                    if (! firstIn || ! shift) {
                        return { worked, late: 0, earlyLeave: 0, overtime: 0, status: firstIn ? 'Present' : 'Absent' };
                    }

                    const base = this.attendanceDate || this.firstIn.slice(0, 10);
                    const shiftStart = new Date(base + 'T' + shift.start_time);
                    let shiftEnd = new Date(base + 'T' + shift.end_time);
                    if (shiftEnd <= shiftStart) {
                        shiftEnd = new Date(shiftEnd.getTime() + 86400000);
                    }

                    const graceInDeadline = new Date(shiftStart.getTime() + shift.grace_in_minutes * 60000);
                    const isLate = firstIn > graceInDeadline;
                    const late = isLate ? Math.round((firstIn - shiftStart) / 60000) : 0;

                    let earlyLeave = 0;
                    let overtime = 0;
                    if (lastOut) {
                        const graceOutBoundary = new Date(shiftEnd.getTime() - shift.grace_out_minutes * 60000);
                        if (lastOut < graceOutBoundary) {
                            earlyLeave = Math.round((shiftEnd - lastOut) / 60000);
                        }

                        const overtimeThreshold = new Date(shiftEnd.getTime() + shift.overtime_after_minutes * 60000);
                        if (lastOut > overtimeThreshold) {
                            overtime = Math.round((lastOut - shiftEnd) / 60000);
                        }
                    }

                    return { worked, late, earlyLeave, overtime, status: isLate ? 'Late' : 'Present' };
                },
                get effectiveStatus() {
                    if (['Absent', 'Leave', 'Holiday'].includes(this.status)) {
                        return this.status;
                    }

                    return this.firstIn ? this.computed.status : 'Absent';
                },
                get workedDisplay() {
                    const total = this.computed.worked;
                    const hours = Math.floor(total / 60);

                    return hours + ':' + String(total % 60).padStart(2, '0');
                },
                applyAuto() {
                    const metrics = this.computed;
                    this.lateMinutes = String(metrics.late);
                    this.earlyLeaveMinutes = String(metrics.earlyLeave);
                    this.overtimeMinutes = String(metrics.overtime);
                    this.workedMinutes = String(metrics.worked);
                    if (! ['Absent', 'Leave', 'Holiday'].includes(this.status)) {
                        this.status = this.firstIn ? metrics.status : 'Absent';
                    }
                },
            };
        };
    </script>

    <div class="w-full overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <form method="POST" action="{{ route('attendance.update', $record) }}" class="p-6" x-data="attendanceEditForm()">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div>
                    <label for="employee" class="block text-xs font-medium text-slate-700 mb-1">Employee</label>
                    <input type="text" readonly value="{{ $record->employee->full_name }} ({{ $record->employee->emp_pin }})" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="attendance_date" class="block text-xs font-medium text-slate-700 mb-1">Date</label>
                    @include('partials.bs-date-fields', [
                        'prefix' => 'attendance',
                        'bsYear' => old('attendance_year', optional(\App\Support\BikramSambat::fromAd($record->attendance_date))['year'] ?? \App\Support\BikramSambat::today()['year']),
                        'bsMonth' => old('attendance_month', optional(\App\Support\BikramSambat::fromAd($record->attendance_date))['month'] ?? 1),
                        'bsDay' => old('attendance_day', optional(\App\Support\BikramSambat::fromAd($record->attendance_date))['day'] ?? 1),
                        'withMonth' => false,
                        'showDay' => true,
                    ])
                </div>

                <div>
                    <label for="shift_id" class="block text-xs font-medium text-slate-700 mb-1">Shift</label>
                    <select id="shift_id" name="shift_id" x-model="shiftId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
                    <select id="status" name="status" x-model="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" {{ $record->status === $status ? 'selected' : '' }}>{{ $status->value }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="first_in" class="block text-xs font-medium text-slate-700 mb-1">First In</label>
                    <input type="datetime-local" id="first_in" name="first_in" value="{{ $firstInValue }}" x-model="firstIn" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="last_out" class="block text-xs font-medium text-slate-700 mb-1">Last Out</label>
                    <input type="datetime-local" id="last_out" name="last_out" value="{{ $lastOutValue }}" x-model="lastOut" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="late_minutes" class="block text-xs font-medium text-slate-700 mb-1">Late (minutes)</label>
                    <input type="number" id="late_minutes" name="late_minutes" value="{{ old('late_minutes', $record->late_minutes) }}" min="0" x-model="lateMinutes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="early_leave_minutes" class="block text-xs font-medium text-slate-700 mb-1">Early Leave (minutes)</label>
                    <input type="number" id="early_leave_minutes" name="early_leave_minutes" value="{{ old('early_leave_minutes', $record->early_leave_minutes) }}" min="0" x-model="earlyLeaveMinutes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="overtime_minutes" class="block text-xs font-medium text-slate-700 mb-1">Overtime (minutes)</label>
                    <input type="number" id="overtime_minutes" name="overtime_minutes" value="{{ old('overtime_minutes', $record->overtime_minutes) }}" min="0" x-model="overtimeMinutes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="worked_minutes" class="block text-xs font-medium text-slate-700 mb-1">Worked (minutes)</label>
                    <input type="number" id="worked_minutes" name="worked_minutes" value="{{ old('worked_minutes', $record->worked_minutes) }}" min="0" placeholder="Auto from punches" x-model="workedMinutes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-[11px] text-slate-400">Leave blank to auto-calculate from First In / Last Out.</p>
                </div>

                <div class="lg:col-span-4">
                    <label for="remarks" class="block text-xs font-medium text-slate-700 mb-1">Remarks</label>
                    <textarea id="remarks" name="remarks" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('remarks', $record->remarks ?? '') }}</textarea>
                </div>
            </div>

            <div class="mt-6 rounded-lg border border-indigo-200 bg-indigo-50/70 p-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800">Auto-calculation preview</h3>
                        <p class="text-[11px] text-slate-500">Live values derived from the punches against the selected shift. The server recalculates authoritatively on save.</p>
                    </div>
                    <button
                        type="button"
                        @click="applyAuto()"
                        class="inline-flex items-center rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-2 text-xs font-semibold text-white shadow-sm transition"
                    >
                        Apply auto-calculated values
                    </button>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                    <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                        <div class="text-[10px] uppercase tracking-wide text-slate-400">Worked Hours</div>
                        <div class="text-sm font-semibold text-slate-800">
                            <span x-text="workedDisplay"></span>
                            <span class="text-[11px] font-normal text-slate-400" x-text="'(' + computed.worked + ' min)'"></span>
                        </div>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                        <div class="text-[10px] uppercase tracking-wide text-slate-400">Late</div>
                        <div class="text-sm font-semibold text-slate-800">
                            <span x-text="computed.late"></span>
                            <span class="text-[11px] font-normal text-slate-400">min</span>
                        </div>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                        <div class="text-[10px] uppercase tracking-wide text-slate-400">Early Leave</div>
                        <div class="text-sm font-semibold text-slate-800">
                            <span x-text="computed.earlyLeave"></span>
                            <span class="text-[11px] font-normal text-slate-400">min</span>
                        </div>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                        <div class="text-[10px] uppercase tracking-wide text-slate-400">Overtime</div>
                        <div class="text-sm font-semibold text-slate-800">
                            <span x-text="computed.overtime"></span>
                            <span class="text-[11px] font-normal text-slate-400">min</span>
                        </div>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                        <div class="text-[10px] uppercase tracking-wide text-slate-400">Status</div>
                        <div class="text-sm font-semibold text-slate-800" x-text="effectiveStatus"></div>
                    </div>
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