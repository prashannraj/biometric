@extends('layouts.app')

@section('title', 'Add Attendance')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Add Daily Attendance</h1>
            <p class="text-sm text-slate-500">Manually add attendance for an employee on a selected date (Super Admin only).</p>
        </div>
        <a
            href="{{ route('attendance.daily') }}"
            class="inline-flex items-center rounded-lg bg-slate-600 hover:bg-slate-700 px-4 py-2 text-sm font-medium text-white shadow-sm transition"
        >
            Back to Daily Report
        </a>
    </div>

    <div x-data="{ attendanceMode: @js(old('attendance_mode', 'single')) }">
        <div class="mb-4 inline-flex rounded-lg bg-slate-100 p-1" role="tablist" aria-label="Attendance entry mode">
            <button type="button" role="tab" :aria-selected="attendanceMode === 'single'" @click="attendanceMode = 'single'" :class="attendanceMode === 'single' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="rounded-md px-4 py-2 text-sm font-medium transition">
                Single Employee
            </button>
            <button type="button" role="tab" :aria-selected="attendanceMode === 'bulk'" @click="attendanceMode = 'bulk'" :class="attendanceMode === 'bulk' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="rounded-md px-4 py-2 text-sm font-medium transition">
                Bulk Add
            </button>
        </div>

        <div x-show="attendanceMode === 'single'">
    <div class="w-full overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <form method="POST" action="{{ route('attendance.store') }}" class="p-6" x-data="attendanceCreateForm()" x-init="init()">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div>
                    <label for="employee_id" class="block text-xs font-medium text-slate-700 mb-1">Employee</label>
                    <select id="employee_id" name="employee_id" x-model="employeeId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">— Select Employee —</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}">{{ $employee->full_name }} (PIN {{ $employee->emp_pin }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="attendance_date" class="block text-xs font-medium text-slate-700 mb-1">Date (BS Year / Month / Day)</label>
                    @include('partials.bs-date-fields', [
                        'prefix' => 'attendance',
                        'bsDate' => old('attendance') ?: (\App\Support\BikramSambat::toBsString(old('attendance_date')) ?? null),
                        'withMonth' => true,
                        'showDay' => true,
                        'useDatePicker' => true,
                        'submitName' => 'attendance_date',
                    ])
                    @error('attendance_date')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="shift_id" class="block text-xs font-medium text-slate-700 mb-1">Shift</label>
                    <select id="shift_id" name="shift_id" x-model="shiftId" @change="handleShiftChange($event.target.value)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">— None —</option>
                        @foreach ($shifts as $shift)
                            <option
                                value="{{ $shift->id }}"
                                data-start-time="{{ substr($shift->start_time, 0, 5) }}"
                                data-end-time="{{ substr($shift->end_time, 0, 5) }}"
                                data-grace-in-minutes="{{ $shift->grace_in_minutes }}"
                                data-grace-out-minutes="{{ $shift->grace_out_minutes }}"
                                data-overtime-after-minutes="{{ $shift->overtime_after_minutes }}"
                            >{{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="block text-xs font-medium text-slate-700 mb-1">Status</label>
                    <select id="status" name="status" x-model="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}">{{ $status->value }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="first_in_bs_date" class="block text-xs font-medium text-slate-700 mb-1">First In (BS Date)</label>
                    <input type="text" id="first_in_bs_date" name="first_in_bs_date" value="{{ old('first_in_bs_date', $defaultBsDate) }}" x-model="firstInBsDate" @input="firstInDateManuallyChanged = true" @blur="firstInBsDate = formatBsDate(firstInBsDate)" inputmode="text" autocomplete="off" placeholder="मंसिर १, २०८३" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <input type="hidden" name="first_in_date_manual" :value="firstInDateManuallyChanged ? '1' : '0'">
                    <label for="first_in_time" class="block text-xs font-medium text-slate-700 mt-2 mb-1">Time (24-hour)</label>
                    <input type="hidden" name="first_in_time_auto_shift" :value="firstInTimeAutoShift ? '1' : '0'">
                    <input type="time" id="first_in_time" name="first_in_time" value="{{ old('first_in_time') }}" x-model="firstInTime" @input="firstInTimeAutoShift = false" @change="firstInTimeAutoShift = false" step="60" lang="en-GB" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('first_in')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="last_out_bs_date" class="block text-xs font-medium text-slate-700 mb-1">Last Out (BS Date)</label>
                    <input type="text" id="last_out_bs_date" name="last_out_bs_date" value="{{ old('last_out_bs_date', $defaultBsDate) }}" x-model="lastOutBsDate" @input="lastOutDateManuallyChanged = true" @blur="lastOutBsDate = formatBsDate(lastOutBsDate)" inputmode="text" autocomplete="off" placeholder="मंसिर १, २०८३" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <input type="hidden" name="last_out_date_manual" :value="lastOutDateManuallyChanged ? '1' : '0'">
                    <label for="last_out_time" class="block text-xs font-medium text-slate-700 mt-2 mb-1">Time (24-hour)</label>
                    <input type="hidden" name="last_out_time_auto_shift" :value="lastOutTimeAutoShift ? '1' : '0'">
                    <input type="time" id="last_out_time" name="last_out_time" value="{{ old('last_out_time') }}" x-model="lastOutTime" @input="lastOutTimeAutoShift = false" @change="lastOutTimeAutoShift = false" step="60" lang="en-GB" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('last_out')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="late_minutes" class="block text-xs font-medium text-slate-700 mb-1">Late (minutes)</label>
                    <input type="number" id="late_minutes" name="late_minutes" value="{{ old('late_minutes', '') }}" min="0" x-model="lateMinutes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="early_leave_minutes" class="block text-xs font-medium text-slate-700 mb-1">Early Leave (minutes)</label>
                    <input type="number" id="early_leave_minutes" name="early_leave_minutes" value="{{ old('early_leave_minutes', '') }}" min="0" x-model="earlyLeaveMinutes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="overtime_minutes" class="block text-xs font-medium text-slate-700 mb-1">Overtime (minutes)</label>
                    <input type="number" id="overtime_minutes" name="overtime_minutes" value="{{ old('overtime_minutes', '') }}" min="0" x-model="overtimeMinutes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="worked_minutes" class="block text-xs font-medium text-slate-700 mb-1">Worked (minutes)</label>
                    <input type="number" id="worked_minutes" name="worked_minutes" value="{{ old('worked_minutes', '') }}" min="0" placeholder="Auto from punches" x-model="workedMinutes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-[11px] text-slate-400">Leave blank to auto-calculate from First In / Last Out.</p>
                </div>

                <div class="lg:col-span-4">
                    <label for="remarks" class="block text-xs font-medium text-slate-700 mb-1">Remarks</label>
                    <textarea id="remarks" name="remarks" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('remarks', '') }}</textarea>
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
                    Save Attendance
                </button>
            </div>
        </form>
    </div>

    <script>
        window.attendanceCreateForm = function () {
            return {
                employeeId: @js(old('employee_id')),
                shiftId: @js(old('shift_id')),
                bsMinYear: @js(\App\Support\BikramSambat::MIN_YEAR),
                bsMonthLengths: @js($bsMonthLengths),
                bsMonthNames: @js(\App\Support\BikramSambat::MONTHS_NE),
                bsEnglishMonthNames: @js(\App\Support\BikramSambat::MONTHS_EN),
                firstInBsDate: @js(old('first_in_bs_date', $defaultBsDate)),
                firstInTime: @js(old('first_in_time', '')),
                firstInTimeAutoShift: @js(old('first_in_time_auto_shift') === '1'),
                lastOutBsDate: @js(old('last_out_bs_date', $defaultBsDate)),
                lastOutTime: @js(old('last_out_time', '')),
                lastOutTimeAutoShift: @js(old('last_out_time_auto_shift') === '1'),
                firstInDateManuallyChanged: @js(old('first_in_date_manual') === '1'),
                lastOutDateManuallyChanged: @js(old('last_out_date_manual') === '1'),
                lateMinutes: @js((string) old('late_minutes', '')),
                earlyLeaveMinutes: @js((string) old('early_leave_minutes', '')),
                overtimeMinutes: @js((string) old('overtime_minutes', '')),
                workedMinutes: @js((string) old('worked_minutes', '')),
                status: @js(old('status', 'Present')),
                init() {
                    this.$nextTick(() => {
                        this.firstInBsDate = this.formatBsDate(this.firstInBsDate);
                        this.lastOutBsDate = this.formatBsDate(this.lastOutBsDate);
                        this.syncPunchDates();
                        this.syncShiftTimes();

                        const mainDateSelector = '[name="attendance"], [name="attendance_bs_date"], [name="attendance_date"], [name="attendance_year"], [name="attendance_month"], [name="attendance_day"]';
                        const syncOnDateInput = (event) => {
                            const target = event.target;

                            if (target && this.$root.contains(target) && target.matches && target.matches(mainDateSelector)) {
                                this.syncPunchDates(target.name);
                            }
                        };
                        const syncAfterPickerUpdate = () => window.requestAnimationFrame(() => this.syncPunchDates());
                        document.addEventListener('input', syncOnDateInput, true);
                        document.addEventListener('change', syncOnDateInput, true);
                        document.addEventListener('click', syncAfterPickerUpdate, true);
                    });
                },
                normalizeDigits(value) {
                    return String(value).replace(/[०-९]/g, (digit) => String('०१२३४५६७८९'.indexOf(digit)));
                },
                toNepaliDigits(value) {
                    return String(value).replace(/\d/g, (digit) => '०१२३४५६७८९'[Number(digit)]);
                },
                formatBsParts(date) {
                    return this.toNepaliDigits(this.bsMonthNames[date.month - 1] + ' ' + date.day + ', ' + date.year);
                },
                formatBsDate(value) {
                    const date = this.parseBsDate(value);

                    return date ? this.formatBsParts(date) : this.normalizeDigits(String(value || '').trim());
                },
                parseBsMonthValue(value) {
                    const normalized = this.normalizeDigits(String(value || '').trim()).toLocaleLowerCase();
                    const numericMonth = Number(normalized);

                    if (Number.isInteger(numericMonth) && numericMonth >= 1 && numericMonth <= 12) {
                        return numericMonth;
                    }

                    const nepaliMonth = this.bsMonthNames.findIndex((name) => name.toLocaleLowerCase() === normalized);
                    if (nepaliMonth >= 0) {
                        return nepaliMonth + 1;
                    }

                    const englishMonth = this.bsEnglishMonthNames.findIndex((name) => name.toLocaleLowerCase() === normalized);

                    return englishMonth >= 0 ? englishMonth + 1 : null;
                },
                readMainBsDate(sourceName = '') {
                    const form = this.$root;
                    const explicitDate = form.querySelector('[name="attendance_bs_date"]');
                    const pickerDate = form.querySelector('[name="attendance"]');
                    const directDate = explicitDate?.value || pickerDate?.value || '';
                    const year = form.querySelector('[name="attendance_year"]');
                    const month = form.querySelector('[name="attendance_month"]');
                    const day = form.querySelector('[name="attendance_day"]');
                    let componentDate = null;

                    if (year && month && day && year.value && month.value && day.value) {
                        const monthNumber = this.parseBsMonthValue(month.value);
                        componentDate = monthNumber
                            ? this.parseBsDate([this.normalizeDigits(year.value), monthNumber, this.normalizeDigits(day.value)].join('-'))
                            : null;
                    }

                    const directBsDate = this.parseBsDate(directDate);
                    const preferDirectDate = sourceName === 'attendance' || sourceName === 'attendance_bs_date';
                    const date = preferDirectDate ? directBsDate || componentDate : componentDate || directBsDate;

                    return date ? this.formatBsParts(date) : '';
                },
                syncPunchDates(sourceName = '') {
                    const date = this.readMainBsDate(sourceName);

                    if (!date) {
                        return;
                    }

                    if (!this.firstInDateManuallyChanged) {
                        this.firstInBsDate = date;
                    }

                    if (!this.lastOutDateManuallyChanged) {
                        this.lastOutBsDate = date;
                    }
                },
                handleShiftChange(shiftId) {
                    this.shiftId = shiftId;
                    this.syncShiftTimes();
                },
                syncShiftTimes() {
                    const shift = this.selectedShift;

                    if (!shift) {
                        if (this.firstInTimeAutoShift) {
                            this.firstInTime = '';
                            this.firstInTimeAutoShift = false;
                        }
                        if (this.lastOutTimeAutoShift) {
                            this.lastOutTime = '';
                            this.lastOutTimeAutoShift = false;
                        }

                        return;
                    }

                    if ((!this.firstInTime || this.firstInTimeAutoShift) && shift.startTime) {
                        this.firstInTime = shift.startTime;
                        this.firstInTimeAutoShift = true;
                    } else if (this.firstInTimeAutoShift && !shift.startTime) {
                        this.firstInTime = '';
                        this.firstInTimeAutoShift = false;
                    }

                    if ((!this.lastOutTime || this.lastOutTimeAutoShift) && shift.endTime) {
                        this.lastOutTime = shift.endTime;
                        this.lastOutTimeAutoShift = true;
                    } else if (this.lastOutTimeAutoShift && !shift.endTime) {
                        this.lastOutTime = '';
                        this.lastOutTimeAutoShift = false;
                    }
                },
                parseBsDate(value) {
                    const normalized = this.normalizeDigits(String(value || '').trim());
                    const numericMatch = normalized.match(/^(\d{4})[-/](\d{1,2})[-/](\d{1,2})$/);
                    let year;
                    let month;
                    let day;

                    if (numericMatch) {
                        year = Number(numericMatch[1]);
                        month = Number(numericMatch[2]);
                        day = Number(numericMatch[3]);
                    } else {
                        const textMatch = normalized.match(/^(.+?)\s+(\d{1,2}),?\s+(\d{4})$/u);

                        if (!textMatch) {
                            return null;
                        }

                        const monthName = textMatch[1].trim().toLocaleLowerCase();
                        const nepaliMonth = this.bsMonthNames.findIndex((name) => name.toLocaleLowerCase() === monthName);
                        const englishMonth = this.bsEnglishMonthNames.findIndex((name) => name.toLocaleLowerCase() === monthName);

                        month = nepaliMonth >= 0 ? nepaliMonth + 1 : englishMonth + 1;
                        day = Number(textMatch[2]);
                        year = Number(textMatch[3]);
                    }

                    const monthLengths = this.bsMonthLengths[year];

                    if (!monthLengths || month < 1 || month > 12 || day < 1 || day > monthLengths[month - 1]) {
                        return null;
                    }

                    return { year, month, day };
                },
                bsDayNumber(date) {
                    let days = 0;

                    for (let year = this.bsMinYear; year < date.year; year++) {
                        const monthLengths = this.bsMonthLengths[year];
                        if (!monthLengths) {
                            return null;
                        }
                        days += monthLengths.reduce((total, length) => total + length, 0);
                    }

                    const monthLengths = this.bsMonthLengths[date.year];
                    for (let month = 0; month < date.month - 1; month++) {
                        days += monthLengths[month];
                    }

                    return days + date.day;
                },
                punchTimestamp(bsDate, time) {
                    const dateValue = bsDate.trim() ? bsDate : this.readMainBsDate();
                    const date = this.parseBsDate(dateValue);
                    const timeMatch = this.normalizeDigits(time.trim()).match(/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/);

                    if (!date || !timeMatch) {
                        return null;
                    }

                    const dayNumber = this.bsDayNumber(date);
                    if (dayNumber === null) {
                        return null;
                    }

                    return dayNumber * 86400
                        + Number(timeMatch[1]) * 3600
                        + Number(timeMatch[2]) * 60
                        + Number(timeMatch[3] || 0);
                },
                timeToSeconds(value) {
                    const match = this.normalizeDigits(String(value || '').trim()).match(/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/);

                    return match
                        ? Number(match[1]) * 3600 + Number(match[2]) * 60 + Number(match[3] || 0)
                        : null;
                },
                get selectedShift() {
                    const shiftId = this.shiftId;
                    const select = this.$root.querySelector('[name="shift_id"]');
                    const option = select && select.options[select.selectedIndex];

                    if (!shiftId || !option || option.value !== String(shiftId)) {
                        return null;
                    }

                    return {
                        startTime: option.dataset.startTime || '',
                        endTime: option.dataset.endTime || '',
                        graceInMinutes: Number(option.dataset.graceInMinutes || 0),
                        graceOutMinutes: Number(option.dataset.graceOutMinutes || 0),
                        overtimeAfterMinutes: Number(option.dataset.overtimeAfterMinutes || 0),
                    };
                },
                get computed() {
                    const firstIn = this.punchTimestamp(this.firstInBsDate, this.firstInTime);
                    const lastOut = this.punchTimestamp(this.lastOutBsDate, this.lastOutTime);
                    const shift = this.selectedShift;

                    let worked = 0;
                    if (firstIn !== null && lastOut !== null && lastOut > firstIn) {
                        worked = Math.round((lastOut - firstIn) / 60);
                    }

                    let late = 0;
                    let earlyLeave = 0;
                    let overtime = 0;
                    let computedStatus = firstIn === null ? 'Absent' : 'Present';
                    const attendanceDate = this.parseBsDate(this.readMainBsDate());
                    const attendanceDay = attendanceDate ? this.bsDayNumber(attendanceDate) : null;
                    const shiftStartSeconds = shift ? this.timeToSeconds(shift.startTime) : null;
                    const shiftEndSeconds = shift ? this.timeToSeconds(shift.endTime) : null;

                    if (firstIn !== null && attendanceDay !== null && shiftStartSeconds !== null && shiftEndSeconds !== null) {
                        const shiftStart = attendanceDay * 86400 + shiftStartSeconds;
                        let shiftEnd = attendanceDay * 86400 + shiftEndSeconds;
                        if (shiftEnd <= shiftStart) {
                            shiftEnd += 86400;
                        }

                        const isLate = firstIn > shiftStart + shift.graceInMinutes * 60;
                        late = isLate ? Math.trunc((firstIn - shiftStart) / 60) : 0;
                        computedStatus = isLate ? 'Late' : 'Present';

                        if (lastOut !== null) {
                            const graceOutBoundary = shiftEnd - shift.graceOutMinutes * 60;
                            if (lastOut < graceOutBoundary) {
                                earlyLeave = Math.trunc((shiftEnd - lastOut) / 60);
                            }

                            const overtimeThreshold = shiftEnd + shift.overtimeAfterMinutes * 60;
                            if (lastOut > overtimeThreshold) {
                                overtime = Math.trunc((lastOut - shiftEnd) / 60);
                            }
                        }
                    }

                    return { worked, late, earlyLeave, overtime, status: computedStatus };
                },
                get effectiveStatus() {
                    if (['Absent', 'Leave', 'Holiday'].includes(this.status)) {
                        return this.status;
                    }

                    return this.computed.status;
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
                    if (!['Absent', 'Leave', 'Holiday'].includes(this.status)) {
                        this.status = metrics.status;
                    }
                },
            };
        };
    </script>
        </div>

        <div x-show="attendanceMode === 'bulk'" x-cloak>
            <form method="POST" action="{{ route('attendance.store') }}" class="rounded-lg border border-slate-200 bg-white p-6" x-data="bulkAttendanceForm()" x-init="init()">
                @csrf
                <input type="hidden" name="attendance_mode" value="bulk">
                <input type="hidden" name="bulk_bs_date" :value="bulkBsDate">
                <input type="hidden" name="bulk_first_in_bs_date" :value="firstInBsDate">
                <input type="hidden" name="bulk_last_out_bs_date" :value="lastOutBsDate">
                <input type="hidden" name="bulk_first_in_time_auto_shift" :value="firstInTimeAutoShift ? '1' : '0'">
                <input type="hidden" name="bulk_last_out_time_auto_shift" :value="lastOutTimeAutoShift ? '1' : '0'">

                @if ($errors->any() && old('attendance_mode') === 'bulk')
                    <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Shared BS Date</label>
                        @include('partials.bs-date-fields', [
                            'prefix' => 'bulk_attendance',
                            'bsDate' => old('bulk_attendance') ?: (\App\Support\BikramSambat::toBsString(old('bulk_attendance_date')) ?? $defaultBsDateIso),
                            'withMonth' => true,
                            'showDay' => true,
                            'useDatePicker' => true,
                            'submitName' => 'bulk_attendance_date',
                        ])
                        @error('bulk_ad_date')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="bulk_shift_id" class="block text-xs font-medium text-slate-700 mb-1">Shared Shift</label>
                        <select id="bulk_shift_id" name="bulk_shift_id" x-model="shiftId" @change="handleShiftChange($event.target.value)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Use each employee's assigned shift</option>
                            @foreach ($shifts as $shift)
                                <option
                                    value="{{ $shift->id }}"
                                    data-start-time="{{ substr($shift->start_time, 0, 5) }}"
                                    data-end-time="{{ substr($shift->end_time, 0, 5) }}"
                                    data-grace-in-minutes="{{ $shift->grace_in_minutes }}"
                                    data-grace-out-minutes="{{ $shift->grace_out_minutes }}"
                                    data-overtime-after-minutes="{{ $shift->overtime_after_minutes }}"
                                >{{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="bulk_status" class="block text-xs font-medium text-slate-700 mb-1">Shared Status</label>
                        <select id="bulk_status" name="bulk_status" x-model="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="auto">Auto from shift</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}">{{ $status->value }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Punch Dates (BS)</label>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" readonly x-model="firstInBsDate" aria-label="First In BS date" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                            <input type="text" readonly x-model="lastOutBsDate" aria-label="Last Out BS date" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                        </div>
                        <p class="mt-1 text-[11px] text-slate-400">Both follow the shared date.</p>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <div>
                        <label for="bulk_first_in_time" class="block text-xs font-medium text-slate-700 mb-1">Shared First In (24-hour)</label>
                        <input type="time" id="bulk_first_in_time" name="bulk_first_in_time" value="{{ old('bulk_first_in_time') }}" x-model="firstInTime" @input="firstInTimeAutoShift = false" @change="firstInTimeAutoShift = false" step="60" lang="en-GB" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="bulk_last_out_time" class="block text-xs font-medium text-slate-700 mb-1">Shared Last Out (24-hour)</label>
                        <input type="time" id="bulk_last_out_time" name="bulk_last_out_time" value="{{ old('bulk_last_out_time') }}" x-model="lastOutTime" @input="lastOutTimeAutoShift = false" @change="lastOutTimeAutoShift = false" step="60" lang="en-GB" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="bulk_remarks" class="block text-xs font-medium text-slate-700 mb-1">Shared Remarks</label>
                        <input type="text" id="bulk_remarks" name="bulk_remarks" value="{{ old('bulk_remarks') }}" maxlength="500" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="mt-7">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-800">Employees</h2>
                            <p class="text-xs text-slate-500"><span x-text="selectedEmployees.length"></span> selected. Blank row overrides use the shared values.</p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <input type="search" x-model="search" placeholder="Search name or PIN" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <select x-model="departmentFilter" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" aria-label="Filter by department">
                                <option value="">All departments</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}">{{ $department->name }}</option>
                                @endforeach
                            </select>
                            <div class="flex gap-2">
                                <button type="button" @click="toggleVisibleEmployees(true)" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Select All</button>
                                <button type="button" @click="toggleVisibleEmployees(false)" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Clear Visible</button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 overflow-x-auto rounded-lg border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-3 py-3">Select / Employee</th>
                                    <th class="px-3 py-3">PIN</th>
                                    <th class="px-3 py-3">Department</th>
                                    <th class="px-3 py-3">Status Override</th>
                                    <th class="px-3 py-3">First In Override</th>
                                    <th class="px-3 py-3">Last Out Override</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($employees as $employee)
                                    <tr
                                        data-employee-row
                                        data-employee-id="{{ $employee->id }}"
                                        data-name="{{ $employee->full_name }}"
                                        data-pin="{{ $employee->emp_pin }}"
                                        data-department="{{ $employee->department_id ?? '' }}"
                                        data-department-name="{{ $employee->department?->name ?? '' }}"
                                        x-show="matchesEmployee($el)"
                                    >
                                        <td class="whitespace-nowrap px-3 py-2.5">
                                            <label class="flex items-center gap-2 font-medium text-slate-800">
                                                <input type="checkbox" name="employee_ids[]" value="{{ $employee->id }}" x-model="selectedEmployees" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                <span>{{ $employee->full_name }}</span>
                                            </label>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-2.5 text-slate-600">{{ $employee->emp_pin }}</td>
                                        <td class="whitespace-nowrap px-3 py-2.5 text-slate-600">{{ $employee->department?->name ?? '—' }}</td>
                                        <td class="px-3 py-2.5">
                                            <select name="overrides[{{ $employee->id }}][status]" class="min-w-32 rounded-md border border-slate-300 px-2 py-1.5 text-xs">
                                                <option value="">Shared</option>
                                                @foreach ($statuses as $status)
                                                    <option value="{{ $status->value }}" @selected(old('overrides.'.$employee->id.'.status') === $status->value)>{{ $status->value }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <input type="time" name="overrides[{{ $employee->id }}][first_in_time]" value="{{ old('overrides.'.$employee->id.'.first_in_time') }}" step="60" lang="en-GB" aria-label="First In override for {{ $employee->full_name }}" class="min-w-28 rounded-md border border-slate-300 px-2 py-1.5 text-xs">
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <input type="time" name="overrides[{{ $employee->id }}][last_out_time]" value="{{ old('overrides.'.$employee->id.'.last_out_time') }}" step="60" lang="en-GB" aria-label="Last Out override for {{ $employee->full_name }}" class="min-w-28 rounded-md border border-slate-300 px-2 py-1.5 text-xs">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button type="submit" class="rounded-lg bg-indigo-600 hover:bg-indigo-700 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition">
                        Save Attendance for Selected Employees
                    </button>
                </div>
            </form>

            <script>
                window.bulkAttendanceForm = function () {
                    return {
                        selectedEmployees: @js(array_map('strval', (array) old('employee_ids', []))),
                        search: '',
                        departmentFilter: '',
                        shiftId: @js(old('bulk_shift_id', '')),
                        status: @js(old('bulk_status', 'auto')),
                        bulkBsDate: @js(old('bulk_bs_date', $defaultBsDate)),
                        firstInBsDate: @js(old('bulk_first_in_bs_date', $defaultBsDate)),
                        lastOutBsDate: @js(old('bulk_last_out_bs_date', $defaultBsDate)),
                        firstInTime: @js(old('bulk_first_in_time', '')),
                        lastOutTime: @js(old('bulk_last_out_time', '')),
                        firstInTimeAutoShift: @js(old('bulk_first_in_time_auto_shift') === '1'),
                        lastOutTimeAutoShift: @js(old('bulk_last_out_time_auto_shift') === '1'),
                        bsMinYear: @js(\App\Support\BikramSambat::MIN_YEAR),
                        bsMonthLengths: @js($bsMonthLengths),
                        bsMonthNames: @js(\App\Support\BikramSambat::MONTHS_NE),
                        bsEnglishMonthNames: @js(\App\Support\BikramSambat::MONTHS_EN),
                        init() {
                            this.$nextTick(() => {
                                this.syncBulkDate();
                                this.syncShiftTimes();
                                const selector = '[name="bulk_attendance"], [name="bulk_attendance_bs_date"], [name="bulk_attendance_year"], [name="bulk_attendance_month"], [name="bulk_attendance_day"]';
                                const sync = (event) => {
                                    const target = event.target;
                                    if (target && this.$root.contains(target) && target.matches && target.matches(selector)) {
                                        this.syncBulkDate(target.name);
                                    }
                                };
                                document.addEventListener('input', sync, true);
                                document.addEventListener('change', sync, true);
                                document.addEventListener('click', () => window.requestAnimationFrame(() => this.syncBulkDate()), true);
                            });
                        },
                        normalizeDigits(value) {
                            return String(value || '').replace(/[०-९]/g, (digit) => String('०१२३४५६७८९'.indexOf(digit)));
                        },
                        toNepaliDigits(value) {
                            return String(value).replace(/\d/g, (digit) => '०१२३४५६७८९'[Number(digit)]);
                        },
                        parseBsMonth(value) {
                            const normalized = this.normalizeDigits(value).trim().toLocaleLowerCase();
                            const numericMonth = Number(normalized);
                            if (Number.isInteger(numericMonth) && numericMonth >= 1 && numericMonth <= 12) {
                                return numericMonth;
                            }
                            const nepaliMonth = this.bsMonthNames.findIndex((month) => month.toLocaleLowerCase() === normalized);
                            if (nepaliMonth >= 0) {
                                return nepaliMonth + 1;
                            }
                            const englishMonth = this.bsEnglishMonthNames.findIndex((month) => month.toLocaleLowerCase() === normalized);

                            return englishMonth >= 0 ? englishMonth + 1 : null;
                        },
                        parseBsDate(value) {
                            const normalized = this.normalizeDigits(value).trim();
                            const numeric = normalized.match(/^(\d{4})[-/](\d{1,2})[-/](\d{1,2})$/);
                            let year;
                            let month;
                            let day;
                            if (numeric) {
                                year = Number(numeric[1]);
                                month = Number(numeric[2]);
                                day = Number(numeric[3]);
                            } else {
                                const text = normalized.match(/^(.+?)\s+(\d{1,2}),?\s+(\d{4})$/u);
                                if (!text) {
                                    return null;
                                }
                                year = Number(text[3]);
                                month = this.parseBsMonth(text[1]);
                                day = Number(text[2]);
                            }
                            const monthLengths = this.bsMonthLengths[year];
                            return monthLengths && month >= 1 && month <= 12 && day >= 1 && day <= monthLengths[month - 1]
                                ? { year, month, day }
                                : null;
                        },
                        formatBsDate(date) {
                            return this.toNepaliDigits(this.bsMonthNames[date.month - 1] + ' ' + date.day + ', ' + date.year);
                        },
                        readBulkDate(sourceName = '') {
                            const form = this.$root;
                            const explicit = form.querySelector('[name="bulk_attendance_bs_date"]');
                            const picker = form.querySelector('[name="bulk_attendance"]');
                            const direct = explicit?.value || picker?.value || '';
                            const year = form.querySelector('[name="bulk_attendance_year"]');
                            const month = form.querySelector('[name="bulk_attendance_month"]');
                            const day = form.querySelector('[name="bulk_attendance_day"]');
                            let components = null;
                            if (year && month && day && year.value && month.value && day.value) {
                                const monthNumber = this.parseBsMonth(month.value);
                                components = monthNumber
                                    ? this.parseBsDate([this.normalizeDigits(year.value), monthNumber, this.normalizeDigits(day.value)].join('-'))
                                    : null;
                            }
                            const directDate = this.parseBsDate(direct);
                            const preferDirect = sourceName === 'bulk_attendance' || sourceName === 'bulk_attendance_bs_date';
                            const date = preferDirect ? directDate || components : components || directDate;

                            return date ? this.formatBsDate(date) : '';
                        },
                        syncBulkDate(sourceName = '') {
                            const date = this.readBulkDate(sourceName);
                            if (date) {
                                this.bulkBsDate = date;
                                this.firstInBsDate = date;
                                this.lastOutBsDate = date;
                            }
                        },
                        selectedShift() {
                            const select = this.$root.querySelector('[name="bulk_shift_id"]');
                            const option = select && select.options[select.selectedIndex];
                            if (!this.shiftId || !option || option.value !== String(this.shiftId)) {
                                return null;
                            }

                            return {
                                startTime: option.dataset.startTime || '',
                                endTime: option.dataset.endTime || '',
                            };
                        },
                        handleShiftChange(shiftId) {
                            this.shiftId = shiftId;
                            this.syncShiftTimes();
                        },
                        syncShiftTimes() {
                            const shift = this.selectedShift();
                            if (!shift) {
                                if (this.firstInTimeAutoShift) {
                                    this.firstInTime = '';
                                    this.firstInTimeAutoShift = false;
                                }
                                if (this.lastOutTimeAutoShift) {
                                    this.lastOutTime = '';
                                    this.lastOutTimeAutoShift = false;
                                }

                                return;
                            }
                            if ((!this.firstInTime || this.firstInTimeAutoShift) && shift.startTime) {
                                this.firstInTime = shift.startTime;
                                this.firstInTimeAutoShift = true;
                            }
                            if ((!this.lastOutTime || this.lastOutTimeAutoShift) && shift.endTime) {
                                this.lastOutTime = shift.endTime;
                                this.lastOutTimeAutoShift = true;
                            }
                        },
                        matchesEmployee(row) {
                            const search = this.search.trim().toLocaleLowerCase();
                            const departmentMatches = !this.departmentFilter || row.dataset.department === this.departmentFilter;
                            const searchable = [row.dataset.name, row.dataset.pin, row.dataset.departmentName].join(' ').toLocaleLowerCase();

                            return departmentMatches && searchable.includes(search);
                        },
                        toggleVisibleEmployees(shouldSelect) {
                            this.$root.querySelectorAll('[data-employee-row]').forEach((row) => {
                                if (!this.matchesEmployee(row)) {
                                    return;
                                }
                                const employeeId = row.dataset.employeeId;
                                const isSelected = this.selectedEmployees.includes(employeeId);
                                if (shouldSelect && !isSelected) {
                                    this.selectedEmployees.push(employeeId);
                                } else if (!shouldSelect && isSelected) {
                                    this.selectedEmployees = this.selectedEmployees.filter((id) => id !== employeeId);
                                }
                            });
                        },
                    };
                };
            </script>
        </div>
    </div>
@endsection