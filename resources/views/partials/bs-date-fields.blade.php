@php
    $prefix = $prefix ?? 'bs';
    $inputId = $id ?? $prefix;
    $submitName = $submitName ?? null;
    $withMonth = (bool) ($withMonth ?? true);
    $showDay = (bool) ($showDay ?? true);
    $withTime = (bool) ($withTime ?? false);
    $placeholder = $placeholder ?? 'मिति छान्नुहोस्';
    $required = (bool) ($required ?? false);
    $today = \App\Support\BikramSambat::today();
    $bsYear = $bsYear ?? null;
    $bsMonth = $bsMonth ?? null;
    $bsDay = $bsDay ?? null;
    $record = $record ?? null;

    $candidateDate = $bsDate ?? $bsDateValue ?? $value ?? null;
    $candidateIsBs = isset($bsDate) || isset($bsDateValue) || is_array($candidateDate);

    if (is_null($candidateDate) && $record) {
        $candidateDate = data_get($record, 'bs_date')
            ?? data_get($record, 'nepali_date')
            ?? data_get($record, 'bs_date_string');
        $candidateIsBs = ! is_null($candidateDate);
    }

    if (is_null($candidateDate) && $record) {
        $candidateDate = data_get($record, 'date')
            ?? data_get($record, 'attendance_date')
            ?? data_get($record, 'created_at');
        $candidateIsBs = false;
    }

    if (is_null($candidateDate) && $record) {
        $recordBsYear = data_get($record, 'bs_year');
        $recordBsMonth = data_get($record, 'bs_month');
        $recordBsDay = data_get($record, 'bs_day');

        if ($recordBsYear && $recordBsMonth && $recordBsDay) {
            $candidateDate = [
                'year' => (int) $recordBsYear,
                'month' => (int) $recordBsMonth,
                'day' => (int) $recordBsDay,
            ];
            $candidateIsBs = true;
        }
    }

    $bs = null;
    if (is_array($candidateDate)) {
        $bs = [
            'year' => (int) ($candidateDate['year'] ?? $candidateDate[0] ?? 0),
            'month' => (int) ($candidateDate['month'] ?? $candidateDate[1] ?? 0),
            'day' => (int) ($candidateDate['day'] ?? $candidateDate[2] ?? 0),
        ];
    } elseif (! is_null($candidateDate) && $candidateDate !== '') {
        if ($candidateIsBs) {
            $candidateString = trim((string) $candidateDate);
            if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $candidateString, $matches) === 1) {
                $bs = [
                    'year' => (int) $matches[1],
                    'month' => (int) $matches[2],
                    'day' => (int) $matches[3],
                ];
            }
        } else {
            $bs = \App\Support\BikramSambat::fromAd($candidateDate);
        }
    }

    if (! is_array($bs) || ! \App\Support\BikramSambat::isValidDate(
        (int) ($bs['year'] ?? 0),
        (int) ($bs['month'] ?? 0),
        (int) ($bs['day'] ?? 0),
    )) {
        $bs = [
            'year' => $bsYear !== null && $bsYear !== '' ? (int) $bsYear : $today['year'],
            'month' => $bsMonth !== null && $bsMonth !== '' ? (int) $bsMonth : $today['month'],
            'day' => $bsDay !== null && $bsDay !== '' ? (int) $bsDay : $today['day'],
        ];
    }

    if (! \App\Support\BikramSambat::isValidDate($bs['year'], $bs['month'], $bs['day'])) {
        $bs = $today;
    }

    $initialTime = '00:00';
    if ($candidateDate instanceof \DateTimeInterface) {
        $initialTime = $candidateDate->format('H:i');
    } elseif (is_string($candidateDate) && preg_match('/[ T](\d{2}:\d{2})/', $candidateDate, $timeMatch) === 1) {
        $initialTime = $timeMatch[1];
    }

    $calendar = [];
    $monthStart = \Carbon\CarbonImmutable::parse(\App\Support\BikramSambat::ANCHOR_AD)->startOfDay();
    for ($year = \App\Support\BikramSambat::MIN_YEAR; $year <= \App\Support\BikramSambat::MAX_YEAR; $year++) {
        for ($month = 1; $month <= 12; $month++) {
            $days = \App\Support\BikramSambat::daysInMonth($year, $month);
            $calendar[$year][$month] = [
                'days' => $days,
                'offset' => $monthStart->dayOfWeek,
                'adStart' => $monthStart->toDateString(),
            ];
            $monthStart = $monthStart->addDays($days);
        }
    }

    $monthNames = \App\Support\BikramSambat::MONTHS_NE;
    $weekdayNames = ['आइत', 'सोम', 'मंगल', 'बुध', 'बिही', 'शुक्र', 'शनि'];
    $initialLabel = \App\Support\BikramSambat::toNepaliDigits(
        \App\Support\BikramSambat::formatDate($bs['year'], $bs['month'], $bs['day'], true),
    );
@endphp

<div
    class="relative w-full"
    x-data="{
        year: @js($bs['year']),
        month: @js($bs['month']),
        day: @js($bs['day']),
        time: @js($initialTime),
        open: false,
        withMonth: @js($withMonth),
        showDay: @js($showDay),
        withTime: @js($withTime),
        minYear: @js(\App\Support\BikramSambat::MIN_YEAR),
        maxYear: @js(\App\Support\BikramSambat::MAX_YEAR),
        monthNames: @js($monthNames),
        weekdayNames: @js($weekdayNames),
        calendar: @js($calendar),
        np(value) { return String(value ?? '').replace(/[0-9]/g, (digit) => '०१२३४५६७८९'[digit]); },
        pad(value, size) { return String(value ?? '').padStart(size, '0'); },
        get monthData() { return this.calendar[this.year]?.[this.month] ?? { days: 0, offset: 0, adStart: '' }; },
        get daysInMonth() { return this.monthData.days; },
        get startOffset() { return this.monthData.offset; },
        get dateValue() { return this.year + '-' + this.pad(this.month, 2) + '-' + this.pad(this.day, 2); },
        get dateLabel() {
            if (! this.withMonth) { return this.np(this.year); }
            if (! this.showDay) { return this.monthNames[this.month - 1] + ' ' + this.np(this.year); }
            return this.monthNames[this.month - 1] + ' ' + this.np(this.day) + ', ' + this.np(this.year);
        },
        get adDate() {
            if (! this.monthData.adStart) { return ''; }
            const date = new Date(this.monthData.adStart + 'T00:00:00Z');
            date.setUTCDate(date.getUTCDate() + this.day - 1);
            return date.getUTCFullYear() + '-' + this.pad(date.getUTCMonth() + 1, 2) + '-' + this.pad(date.getUTCDate(), 2);
        },
        get submittedAdDate() { return this.withTime ? this.adDate + 'T' + this.time : this.adDate; },
        get yearChoices() {
            const first = Math.max(this.minYear, Math.floor(this.year / 10) * 10);
            const last = Math.min(this.maxYear, first + 9);
            return Array.from({ length: last - first + 1 }, (_, index) => first + index);
        },
        changeMonth(delta) {
            const next = this.year * 12 + this.month - 1 + delta;
            const nextYear = Math.floor(next / 12);
            if (nextYear < this.minYear || nextYear > this.maxYear) { return; }
            this.year = nextYear;
            this.month = (next % 12) + 1;
            this.day = Math.min(this.day, this.monthData.days);
        },
        changeYear(delta) {
            const nextYear = this.year + delta;
            if (nextYear < this.minYear || nextYear > this.maxYear) { return; }
            this.year = nextYear;
            this.day = Math.min(this.day, this.monthData.days);
        },
        changeDecade(delta) {
            this.year = Math.max(this.minYear, Math.min(this.maxYear, Math.floor(this.year / 10) * 10 + delta * 10));
        },
        selectDay(day) { this.day = day; this.open = false; },
        selectMonth(month) { this.month = month; this.day = 1; this.open = false; },
        selectYear(year) { this.year = year; this.month = 1; this.day = 1; this.open = false; },
    }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
>
    <input
        type="text"
        id="{{ $inputId }}"
        value="{{ $initialLabel }}"
        :value="dateLabel"
        placeholder="{{ $placeholder }}"
        readonly
        @if ($required) required @endif
        aria-readonly="true"
        aria-haspopup="dialog"
        :aria-expanded="open.toString()"
        @click="open = ! open"
        @keydown.enter.prevent="open = ! open"
        class="w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 pr-10 text-sm text-slate-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
    >
    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400" aria-hidden="true">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3M5 11h14M5 5h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z"/>
        </svg>
    </span>
    <input type="hidden" name="{{ $prefix }}" :value="dateValue">
    @if ($submitName)
        <input type="hidden" name="{{ $submitName }}" :value="submittedAdDate">
    @endif

    @if ($withTime)
        <input type="time" x-model="time" class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    @endif

    <div
        x-cloak
        x-show="open"
        x-transition.origin.top.left
        role="dialog"
        aria-label="Nepali date picker"
        class="absolute left-0 top-full z-50 mt-1 w-72 rounded-xl border border-slate-200 bg-white p-3 shadow-xl"
    >
        @if ($withMonth && $showDay)
            <div class="mb-3 flex items-center justify-between">
                <button type="button" @click="changeMonth(-1)" :disabled="year === minYear && month === 1" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 disabled:opacity-30" aria-label="Previous month">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <div class="text-sm font-semibold text-slate-800" x-text="monthNames[month - 1] + ' ' + np(year)"></div>
                <button type="button" @click="changeMonth(1)" :disabled="year === maxYear && month === 12" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 disabled:opacity-30" aria-label="Next month">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
            <div class="mb-1 grid grid-cols-7 text-center text-[11px] font-medium text-slate-400">
                <template x-for="weekday in weekdayNames" :key="weekday">
                    <span class="py-1" x-text="weekday"></span>
                </template>
            </div>
            <div class="grid grid-cols-7 gap-1 text-center text-sm">
                <template x-for="blank in startOffset" :key="'empty-' + blank">
                    <span class="h-8"></span>
                </template>
                <template x-for="calendarDay in daysInMonth" :key="calendarDay">
                    <button
                        type="button"
                        @click="selectDay(calendarDay)"
                        :class="day === calendarDay ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50'"
                        class="h-8 rounded-md transition"
                        x-text="np(calendarDay)"
                    ></button>
                </template>
            </div>
        @elseif ($withMonth)
            <div class="mb-3 flex items-center justify-between">
                <button type="button" @click="changeYear(-1)" :disabled="year === minYear" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 disabled:opacity-30" aria-label="Previous year">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <div class="text-sm font-semibold text-slate-800" x-text="np(year)"></div>
                <button type="button" @click="changeYear(1)" :disabled="year === maxYear" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 disabled:opacity-30" aria-label="Next year">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center text-sm">
                <template x-for="(monthName, index) in monthNames" :key="monthName">
                    <button
                        type="button"
                        @click="selectMonth(index + 1)"
                        :class="month === index + 1 ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50'"
                        class="rounded-md px-2 py-2 transition"
                        x-text="monthName"
                    ></button>
                </template>
            </div>
        @else
            <div class="mb-3 flex items-center justify-between">
                <button type="button" @click="changeDecade(-1)" :disabled="yearChoices[0] === minYear" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 disabled:opacity-30" aria-label="Previous years">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <div class="text-sm font-semibold text-slate-800" x-text="np(yearChoices[0]) + '–' + np(yearChoices[yearChoices.length - 1])"></div>
                <button type="button" @click="changeDecade(1)" :disabled="yearChoices[yearChoices.length - 1] === maxYear" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 disabled:opacity-30" aria-label="Next years">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center text-sm">
                <template x-for="calendarYear in yearChoices" :key="calendarYear">
                    <button
                        type="button"
                        @click="selectYear(calendarYear)"
                        :class="year === calendarYear ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50'"
                        class="rounded-md px-2 py-2 transition"
                        x-text="np(calendarYear)"
                    ></button>
                </template>
            </div>
        @endif
    </div>
</div>
