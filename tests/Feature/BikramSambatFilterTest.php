<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\DailyAttendance;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\OfficeSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Covers the Bikram Sambat (BS) first filtering on Daily Attendance and Reports:
 * the UI submits BS date parts which must be converted to the corresponding AD
 * Y-m-d boundaries for database queries while every period is displayed in BS.
 */
class BikramSambatFilterTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::query()->where('email', 'admin@biotime.local')->firstOrFail();
    }

    private function seedAttendanceOn(string $adDate, string $empPin = '1001'): void
    {
        $employee = Employee::query()->where('emp_pin', $empPin)->firstOrFail();

        DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => $adDate,
            'first_in' => $adDate.' 09:32:00',
            'last_out' => $adDate.' 17:35:00',
            'worked_minutes' => 483,
            'status' => AttendanceStatus::Present,
        ]);
    }

    public function test_daily_attendance_filters_by_bs_date_and_displays_bs_label(): void
    {
        $this->seed(DatabaseSeeder::class);

        // A record stored on the AD date that maps to BS 2083-07-18 (Kartik 18, 2083).
        $this->seedAttendanceOn('2026-11-04', '1001');
        // A different day that must NOT be returned.
        $this->seedAttendanceOn('2026-11-05', '1002');

        $response = $this->actingAs($this->admin())
            ->get('/attendance/daily?bs_year=2083&bs_month=7&bs_day=18');

        $response->assertOk()
            ->assertSee('Kartik 18, 2083')
            ->assertSee('Aarav Sharma')
            ->assertDontSee('Sita Thapa');
    }

    public function test_daily_attendance_export_uses_bs_filenames_and_period_labels(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seedAttendanceOn('2026-11-04', '1001');

        $response = $this->actingAs($this->admin())
            ->get('/attendance/export?bs_date=2083-07-18');

        $response->assertOk();

        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString('daily-attendance-2083-07-18.csv', $disposition);

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Date (BS)', $csv);
        // Period header is expressed in Bikram Sambat (no AD date).
        $this->assertStringContainsString('Kartik 18, 2083', $csv);
        $this->assertStringContainsString('2083-07-18', $csv);
    }

    public function test_reports_monthly_mode_resolves_bs_month_to_ad_range(): void
    {
        $this->seed(DatabaseSeeder::class);

        // BS Kartik 2083 spans AD 2026-10-18 .. 2026-11-16.
        $this->seedAttendanceOn('2026-11-04', '1001');
        // Outside the BS month (Chaitra 2082) — must be excluded.
        $this->seedAttendanceOn('2026-03-20', '1002');

        $response = $this->actingAs($this->admin())
            ->get('/reports?mode=monthly&bs_year=2083&bs_month=7');

        $response->assertOk()
            ->assertSee('Kartik 2083')
            ->assertSee('Aarav Sharma');

        // The BS month is converted to its AD boundaries before querying: only the
        // in-range record is counted (Aarav = 1 present) while the out-of-range record
        // is excluded from the aggregate (Sita = 0 present).
        $csv = $this->actingAs($this->admin())
            ->get('/reports/export-csv?mode=monthly&bs_year=2083&bs_month=7')
            ->streamedContent();

        $this->assertMatchesRegularExpression('/,1001,"Aarav Sharma",[^\n]*,1,0,0,0,/', $csv);
        $this->assertMatchesRegularExpression('/,1002,"Sita Thapa",[^\n]*,0,0,0,0,/', $csv);
    }

    public function test_reports_yearly_mode_resolves_bs_year_to_ad_range(): void
    {
        $this->seed(DatabaseSeeder::class);

        // BS 2083 spans AD 2026-04-14 .. 2027-04-13.
        $this->seedAttendanceOn('2026-11-04', '1001');
        // Belongs to BS 2082 — must be excluded from the 2083 report.
        $this->seedAttendanceOn('2026-03-20', '1002');

        $response = $this->actingAs($this->admin())
            ->get('/reports?mode=yearly&bs_year=2083');

        $response->assertOk()
            ->assertSee('2083 BS')
            ->assertSee('Aarav Sharma');

        $csv = $this->actingAs($this->admin())
            ->get('/reports/export-csv?mode=yearly&bs_year=2083')
            ->streamedContent();

        $this->assertMatchesRegularExpression('/,1001,"Aarav Sharma",[^\n]*,1,0,0,0,/', $csv);
        $this->assertMatchesRegularExpression('/,1002,"Sita Thapa",[^\n]*,0,0,0,0,/', $csv);
    }

    public function test_reports_custom_mode_resolves_bs_start_and_end_range(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->seedAttendanceOn('2026-11-04', '1001');

        $response = $this->actingAs($this->admin())->get(
            '/reports?mode=custom'
            .'&bs_start_year=2083&bs_start_month=7&bs_start_day=1'
            .'&bs_end_year=2083&bs_end_month=7&bs_end_day=30'
        );

        $response->assertOk()
            ->assertSee('Kartik 1, 2083')
            ->assertSee('Kartik 30, 2083')
            ->assertSee('Aarav Sharma');
    }

    public function test_reports_csv_export_writes_bs_period_label_and_filename(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seedAttendanceOn('2026-11-04', '1001');

        $response = $this->actingAs($this->admin())
            ->get('/reports/export-csv?mode=monthly&bs_year=2083&bs_month=7');

        $response->assertOk();

        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString('2083-07-01', $disposition);

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Period', $csv);
        $this->assertStringContainsString('Kartik 2083', $csv);
    }

    public function test_pdf_view_renders_devanagari_designation_and_signatory_without_missing_glyphs(): void
    {
        $this->seed(DatabaseSeeder::class);

        $designation = Designation::query()->create([
            'title' => 'सूचना प्रविधि अधिकृत',
            'level' => 'L2',
        ]);

        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();
        $employee->update([
            'designation_id' => $designation->id,
            'full_name_ne' => 'आरभ शर्मा',
            'sanket_number' => '१२३',
        ]);
        $employee->refresh()->load('designation');

        $office = OfficeSetting::current();

        $html = view('reports.pdf', [
            'mode' => 'monthly',
            'label' => 'Kartik 2083',
            'start' => '2026-10-18',
            'end' => '2026-11-16',
            'selectedDepartmentId' => null,
            'search' => '',
            'preparedBy' => $employee,
            'approvedBy' => $employee,
            'office' => $office,
            'rows' => [[
                'employee' => $employee,
                'present_days' => 5,
                'late_days' => 1,
                'absent_days' => 0,
                'leave_days' => 0,
                'total_late_minutes' => 12,
                'total_overtime_minutes' => 30,
                'total_worked_minutes' => 1440,
                'total_worked_hours' => '24:00',
            ]],
        ])->render();

        // Devanagari survives the UTF-8 normalisation helper (no mojibake / replacement chars).
        $this->assertStringContainsString('सूचना प्रविधि अधिकृत', $html);
        $this->assertStringContainsString('आरभ शर्मा', $html);
        $this->assertStringContainsString('Kartik 2083', $html);

        // The Devanagari TTF font is declared and applied to every element (including
        // designation + signatory cells) so DomPDF never falls back to missing-glyph boxes.
        $this->assertStringContainsString("font-family: 'NotoSansDevanagari';", $html);
        $this->assertStringContainsString(
            "font-family: 'DejaVu Sans', 'NotoSansDevanagari', sans-serif;",
            $html,
        );
        $this->assertStringContainsString(
            "table.signatories td { font-family: 'DejaVu Sans', 'NotoSansDevanagari', sans-serif; }",
            $html,
        );

        // No literal missing-glyph box character leaks into the rendered template.
        $this->assertStringNotContainsString('□', $html);
        $this->assertStringNotContainsString("\u{FFFD}", $html);
    }

    public function test_pdf_export_embeds_devanagari_font_for_designation_and_signatory(): void
    {
        $this->seed(DatabaseSeeder::class);

        $designation = Designation::query()->create([
            'title' => 'सूचना प्रविधि अधिकृत',
            'level' => 'L2',
        ]);

        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();
        $employee->update([
            'designation_id' => $designation->id,
            'full_name_ne' => 'आरभ शर्मा',
        ]);

        $response = $this->actingAs($this->admin())->get(
            '/reports/export-pdf?mode=monthly&bs_year=2083&bs_month=7'
            .'&prepared_by_id='.$employee->id
            .'&approved_by_id='.$employee->id
        );

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));

        $content = (string) $response->getContent();
        $this->assertStringStartsWith('%PDF', $content);
        // The Devanagari font subset is embedded rather than substituted with a fallback.
        $this->assertStringContainsString('NotoSansDevanagari', $content);
    }
}
