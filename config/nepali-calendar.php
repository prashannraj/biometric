<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Calendar Mode
    |--------------------------------------------------------------------------
    |
    | Used by the default ConfigCalendarModeResolver, and therefore by the
    | Carbon ->display()/->displayHuman()/->displayWithDay() macros and the
    | NepaliDate::display() helper. 'bs' or 'ad'.
    |
    | For tenant- or user-specific behaviour, don't change this per-request —
    | bind your own Nrngajurel\NepaliCalendar\Contracts\CalendarModeResolver
    | in your own service provider instead. See the README.
    |
    */
    'mode' => env('NEPALI_CALENDAR_MODE', 'bs'),

    /*
    |--------------------------------------------------------------------------
    | Calendar Mode Resolver
    |--------------------------------------------------------------------------
    |
    | The class bound to CalendarModeResolver. Swap this for your own
    | implementation (e.g. one backed by tenant settings) without touching
    | package code.
    |
    */
    'resolver' => \Nrngajurel\NepaliCalendar\Resolvers\ConfigCalendarModeResolver::class,

    /*
    |--------------------------------------------------------------------------
    | Nepali Digits By Default
    |--------------------------------------------------------------------------
    |
    | Whether ->display() renders digits in Devanagari script by default.
    | Individual macro calls can still override this per call.
    |
    */
    'nepali_digits_default' => false,

    /*
    |--------------------------------------------------------------------------
    | Datepicker Components
    |--------------------------------------------------------------------------
    |
    | Powers the three out-of-the-box Blade components (<x-nepali-calendar::
    | date-picker>, ::date-range-picker, ::month-picker), each of which wraps
    | nrngajurel/nepali-datepicker-pro (loaded via CDN by default — a pure
    | JS/CSS package, not a Composer dependency).
    |
    | Set 'load_assets' to false if you already bundle nepali-datepicker-pro
    | yourself (npm + your own build step) — the components will still render
    | the correct data-nepali-* markup, you just skip the CDN <link>/<script>.
    |
    */
    'datepicker' => [
        'load_assets' => true,

        'assets' => [
            'css' => 'https://unpkg.com/nepali-datepicker-pro/dist/style.css',
            'js' => 'https://unpkg.com/nepali-datepicker-pro/dist/nepali-datepicker-pro.umd.cjs',
        ],
    ],

];
