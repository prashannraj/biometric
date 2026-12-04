<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\OfficeSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_export_writes_utf8_bom_header_and_active_employee_rows(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'admin@biotime.local')->firstOrFail();

        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();

        DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-02',
            'first_in' => '2026-12-02 09:32:00',
            'last_out' => '2026-12-02 17:35:00',
            'worked_minutes' => 483,
            'status' => AttendanceStatus::Present,
        ]);

        $response = $this->actingAs($admin)
            ->get('/reports/export-csv?mode=custom&start_date=2026-12-01&end_date=2026-12-31');

        $response->assertOk();

        $csv = $response->streamedContent();

        // UTF-8 BOM so Excel/LibreOffice detect Nepali Unicode.
        $this->assertSame("\xEF\xBB\xBF", substr($csv, 0, 3));

        // Header row is written.
        $this->assertStringContainsString('Sanket No.', $csv);
        $this->assertStringContainsString('Full Name (EN)', $csv);
        $this->assertStringContainsString('Full Name (नेपाली)', $csv);

        // Data rows for active employees are actually written (not just the header).
        $this->assertStringContainsString('Aarav Sharma', $csv);
        $this->assertStringContainsString('Sita Thapa', $csv);

        // Header + two seeded active employees at minimum.
        $this->assertGreaterThanOrEqual(3, substr_count($csv, "\n"));
    }

    public function test_pdf_view_renders_rows_period_office_and_signatories(): void
    {
        $this->seed(DatabaseSeeder::class);

        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();
        $office = OfficeSetting::current();

        $rows = [[
            'employee' => $employee,
            'present_days' => 3,
            'late_days' => 1,
            'absent_days' => 0,
            'leave_days' => 0,
            'total_late_minutes' => 12,
            'total_overtime_minutes' => 30,
            'total_worked_minutes' => 1440,
            'total_worked_hours' => '24:00',
        ]];

        $html = view('reports.pdf', [
            'mode' => 'daily',
            'label' => '02 Dec, 2026',
            'start' => '2026-12-02',
            'end' => '2026-12-02',
            'selectedDepartmentId' => null,
            'search' => '',
            'preparedBy' => $employee,
            'approvedBy' => null,
            'office' => $office,
            'rows' => $rows,
        ])->render();

        $this->assertStringContainsString('<body>', $html);
        $this->assertStringContainsString('Attendance Report', $html);
        $this->assertStringContainsString('02 Dec, 2026', $html);
        $this->assertStringContainsString('Aarav Sharma', $html);
        $this->assertStringContainsString('Prepared By', $html);
        $this->assertStringContainsString('Approved By', $html);
    }

    public function test_pdf_export_downloads_non_empty_document(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'admin@biotime.local')->firstOrFail();

        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();

        DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-02',
            'first_in' => '2026-12-02 09:32:00',
            'last_out' => '2026-12-02 17:35:00',
            'worked_minutes' => 483,
            'status' => AttendanceStatus::Present,
        ]);

        $response = $this->actingAs($admin)
            ->get('/reports/export-pdf?mode=custom&start_date=2026-12-01&end_date=2026-12-31');

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));

        $content = (string) $response->getContent();
        $this->assertStringStartsWith('%PDF', $content);
        $this->assertGreaterThan(800, strlen($content));
    }
}
