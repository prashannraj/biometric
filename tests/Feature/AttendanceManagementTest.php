<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AttendanceManagementTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        return User::query()->where('email', 'superadmin@biotime.local')->firstOrFail();
    }

    public function test_super_admin_can_manually_update_attendance_and_recalculate_worked_minutes(): void
    {
        $this->seed(DatabaseSeeder::class);

        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();

        $record = DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-02',
            'status' => AttendanceStatus::Absent,
        ]);

        $response = $this->actingAs($this->superAdmin())->put("/attendance/{$record->id}", [
            'attendance_date' => '2026-12-02',
            'first_in' => '2026-12-02T09:00',
            'last_out' => '2026-12-02T18:00',
            'late_minutes' => 0,
            'early_leave_minutes' => 0,
            'overtime_minutes' => 30,
            'worked_minutes' => '',
            'status' => 'Present',
            'remarks' => 'Adjusted by super admin',
        ]);

        $response->assertRedirect(route('attendance.daily', ['date' => '2026-12-02']));

        $record->refresh();
        $this->assertSame('2026-12-02 09:00:00', $record->first_in?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-02 18:00:00', $record->last_out?->format('Y-m-d H:i:s'));
        // Worked minutes auto-calculated from the punches (9 hours).
        $this->assertSame(540, $record->worked_minutes);
        $this->assertSame(30, $record->overtime_minutes);
        $this->assertSame(AttendanceStatus::Present, $record->status);
        $this->assertSame('Adjusted by super admin', $record->remarks);
    }

    public function test_standard_admin_can_also_edit_attendance(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@biotime.local')->firstOrFail();
        $this->assertTrue($admin->can('edit_attendance'));

        $employee = Employee::query()->where('emp_pin', '1002')->firstOrFail();
        $record = DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-03',
            'status' => AttendanceStatus::Absent,
        ]);

        $this->actingAs($admin)
            ->put("/attendance/{$record->id}", [
                'attendance_date' => '2026-12-03',
                'status' => 'Leave',
                'remarks' => 'Approved leave',
            ])
            ->assertRedirect(route('attendance.daily', ['date' => '2026-12-03']));

        $this->assertSame(AttendanceStatus::Leave, $record->refresh()->status);
    }

    public function test_user_without_permission_is_forbidden_from_editing_attendance(): void
    {
        $this->seed(DatabaseSeeder::class);

        $viewer = User::factory()->create(['role' => 'viewer']);
        $this->assertFalse($viewer->can('edit_attendance'));

        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();
        $record = DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-04',
            'status' => AttendanceStatus::Absent,
        ]);

        $this->actingAs($viewer)
            ->put("/attendance/{$record->id}", [
                'attendance_date' => '2026-12-04',
                'status' => 'Present',
            ])
            ->assertForbidden();
    }

    public function test_moving_a_record_onto_an_existing_date_is_rejected(): void
    {
        $this->seed(DatabaseSeeder::class);

        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();

        $first = DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-10',
            'status' => AttendanceStatus::Absent,
        ]);
        DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-11',
            'status' => AttendanceStatus::Absent,
        ]);

        $this->actingAs($this->superAdmin())
            ->put("/attendance/{$first->id}", [
                'attendance_date' => '2026-12-11',
                'status' => 'Present',
            ])
            ->assertSessionHasErrors('attendance_date');

        $this->assertDatabaseHas('daily_attendances', [
            'id' => $first->id,
            'attendance_date' => '2026-12-10 00:00:00',
        ]);
    }

    public function test_monthly_csv_import_creates_and_updates_daily_attendance_without_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);

        $csv = implode("\n", [
            'emp_pin,date,first_in,last_out,status,remarks',
            '1001,2026-12-05,09:45,17:40,Present,Imported',
            '1002,5,09:20,17:00,Late,',
        ]);

        $file = UploadedFile::fake()->createWithContent('attendance-2026-12.csv', $csv);

        $this->actingAs($this->superAdmin())
            ->post(route('attendance.import-csv'), [
                'month' => '2026-12',
                'csv_file' => $file,
            ])
            ->assertRedirect(route('attendance.daily', ['date' => '2026-12-01']));

        $empA = Employee::query()->where('emp_pin', '1001')->firstOrFail();
        $empB = Employee::query()->where('emp_pin', '1002')->firstOrFail();

        $rowA = DailyAttendance::query()
            ->where('employee_id', $empA->id)
            ->whereDate('attendance_date', '2026-12-05')
            ->firstOrFail();
        $this->assertSame('2026-12-05 09:45:00', $rowA->first_in?->format('Y-m-d H:i:s'));
        $this->assertSame(475, $rowA->worked_minutes);
        $this->assertSame(AttendanceStatus::Present, $rowA->status);
        $this->assertSame('Imported', $rowA->remarks);

        // Bare day-of-month "5" resolves against the selected month.
        $rowB = DailyAttendance::query()
            ->where('employee_id', $empB->id)
            ->whereDate('attendance_date', '2026-12-05')
            ->firstOrFail();
        $this->assertSame(AttendanceStatus::Late, $rowB->status);
        $this->assertSame(460, $rowB->worked_minutes);

        // Re-importing the same file must update, not duplicate.
        $again = UploadedFile::fake()->createWithContent('attendance-2026-12.csv', $csv);
        $this->actingAs($this->superAdmin())
            ->post(route('attendance.import-csv'), [
                'month' => '2026-12',
                'csv_file' => $again,
            ])
            ->assertRedirect();

        $this->assertSame(1, DailyAttendance::query()
            ->where('employee_id', $empA->id)
            ->whereDate('attendance_date', '2026-12-05')
            ->count());
        $this->assertSame(1, DailyAttendance::query()
            ->where('employee_id', $empB->id)
            ->whereDate('attendance_date', '2026-12-05')
            ->count());
    }

    public function test_daily_attendance_page_exposes_edit_link_and_import_form_for_authorized_users(): void
    {
        $this->seed(DatabaseSeeder::class);

        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();
        $record = DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-06',
            'status' => AttendanceStatus::Present,
            'first_in' => '2026-12-06 09:00:00',
            'last_out' => '2026-12-06 17:00:00',
        ]);

        $this->actingAs($this->superAdmin())
            ->get(route('attendance.daily', ['date' => '2026-12-06']))
            ->assertOk()
            ->assertSee('Monthly Attendance CSV Import')
            ->assertSee(route('attendance.import-csv'), false)
            ->assertSee(route('attendance.edit', $record), false);
    }
}
