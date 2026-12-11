{{--
    Bikram Sambat (BS) date dropdowns — the single, shared BS selector used by every
    BS-enabled form (Daily Attendance, Reports, Leave Management, Attendance edit, CSV import).

    The submitted values are plain integers ($prefix_year / $prefix_month / $prefix_day);
    controllers convert them to Gregorian (AD) Y-m-d through App\Support\BikramSambat before
    querying or saving, so the database schema stays untouched. Every visible label is
    rendered in Nepali numerals (२०८३-०८-१९).

    Expects (all optional):
      $prefix     – query-parameter prefix (default "bs") => $prefix_year / $prefix_month / $prefix_day
      $bsYear     – selected BS year (defaults to today's BS year)
      $bsMonth    – selected BS month (1-12, defaults to 1)
      $bsDay      – selected BS day (1-32, defaults to 1)
      $withMonth  – render the month dropdown (default true)
      $showDay    – render the day dropdown (default true)
      $years      – overridable year list (defaults to supported BS years)
--}}
@php
    $prefix = $prefix ?? 'bs';
    $withMonth = $withMonth ?? true;
    $showDay = $showDay ?? true;
    $bsYear = (int) ($bsYear ?? \App\Support\BikramSambat::today()['year']);
    $bsMonth = (int) ($bsMonth ?? 1);
    $bsDay = (int) ($bsDay ?? 1);
    $years = $years ?? \App\Support\BikramSambat::yearOptions();
    $months = \App\Support\BikramSambat::MONTHS_EN;
    $selectClass = 'rounded-lg border border-slate-300 px-2 py-1.5 text-sm';
    $nepali = static fn (int $value): string => \App\Support\BikramSambat::toNepaliDigits($value);
@endphp

<div
    class="flex flex-wrap items-center gap-2"
    x-data="{
        year: '{{ $bsYear }}',
        month: '{{ $bsMonth }}',
        day: '{{ $bsDay }}',
        withMonth: @js((bool) $withMonth),
        showDay: @js((bool) $showDay),
        np(value) { return String(value ?? '').replace(/[0-9]/g, (c) => '०१२३४५६७८९'[c]); },
        pad(value, size) { return String(value ?? '').padStart(size, '0'); },
        get label() {
            const y = this.np(this.pad(this.year, 4));
            if (! this.withMonth) { return y; }
            const m = this.np(this.pad(this.month, 2));
            if (! this.showDay) { return y + '-' + m; }
            return y + '-' + m + '-' + this.np(this.pad(this.day, 2));
        },
    }"
>
    <select name="{{ $prefix }}_year" aria-label="BS Year" x-model="year" class="{{ $selectClass }}">
        @foreach ($years as $year)
            <option value="{{ $year }}" @selected($bsYear === (int) $year)>{{ $nepali((int) $year) }} BS</option>
        @endforeach
    </select>

    @if ($withMonth)
        <select name="{{ $prefix }}_month" aria-label="BS Month" x-model="month" class="{{ $selectClass }}">
            @foreach ($months as $index => $name)
                <option value="{{ $index + 1 }}" @selected($bsMonth === $index + 1)>{{ $name }}</option>
            @endforeach
        </select>
    @endif

    @if ($showDay)
        <select name="{{ $prefix }}_day" aria-label="BS Day" x-model="day" class="{{ $selectClass }}">
            @for ($day = 1; $day <= 32; $day++)
                <option value="{{ $day }}" @selected($bsDay === $day)>{{ $nepali($day) }}</option>
            @endfor
        </select>
    @endif

    <span
        class="inline-flex items-center rounded-md bg-slate-100 px-2 py-1 font-mono text-xs text-slate-700"
        title="Bikram Sambat selection"
        x-text="label"
    >{{ \App\Support\BikramSambat::formatNepaliDate($bsYear, $bsMonth, $bsDay) }}</span>
</div>
