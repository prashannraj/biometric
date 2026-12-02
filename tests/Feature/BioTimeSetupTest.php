<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\DeviceCommandStatus;
use App\Models\AttendanceLog;
use App\Models\DailyAttendance;
use App\Models\Department;
use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BioTimeSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_timezone_is_asia_kathmandu(): void
    {
        $this->assertSame('Asia/Kathmandu', config('app.timezone'));
        $this->assertSame('Asia/Kathmandu', date_default_timezone_get());
    }

    public function test_database_seeder_populates_defaults_and_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@biotime.local',
        ]);

        $this->assertDatabaseHas('shifts', [
            'name' => 'Day Shift',
            'start_time' => '09:30:00',
            'end_time' => '17:30:00',
            'grace_in_minutes' => 15,
            'grace_out_minutes' => 10,
            'overtime_after_minutes' => 30,
        ]);

        $this->assertGreaterThanOrEqual(1, Department::query()->count());
        $this->assertDatabaseHas('employees', ['emp_pin' => '1001']);
        $this->assertDatabaseHas('employees', ['emp_pin' => '1002']);
    }

    public function test_admin_can_login_view_dashboard_and_logout(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/dashboard')->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => 'admin@biotime.local',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $response = $this->post('/login', [
            'email' => 'admin@biotime.local',
            'password' => 'Test123@',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $emp1001 = Employee::query()->where('emp_pin', '1001')->firstOrFail();
        $emp1002 = Employee::query()->where('emp_pin', '1002')->firstOrFail();
        $today = today()->toDateString();
        DailyAttendance::query()->create([
            'employee_id' => $emp1001->id,
            'attendance_date' => $today,
            'first_in' => "{$today} 09:30:00",
            'last_out' => "{$today} 17:30:00",
            'worked_minutes' => 480,
            'status' => AttendanceStatus::Present,
        ]);
        DailyAttendance::query()->create([
            'employee_id' => $emp1002->id,
            'attendance_date' => $today,
            'first_in' => "{$today} 09:30:00",
            'last_out' => "{$today} 17:30:00",
            'worked_minutes' => 480,
            'status' => AttendanceStatus::Present,
        ]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('1001')
            ->assertSee('1002');

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_models_relationships_casts_and_unique_constraints(): void
    {
        $this->seed(DatabaseSeeder::class);

        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();
        $this->assertInstanceOf(Department::class, $employee->department);
        $this->assertInstanceOf(Shift::class, $employee->shift);
        $this->assertTrue($employee->is_active);
        $this->assertSame(0, $employee->privilege);

        $device = Device::query()->create([
            'serial_number' => 'ZK-SN-001',
            'device_name' => 'Front Entrance',
            'ip_address' => '192.168.1.201',
        ]);

        $this->assertSame('2.4.1', $device->fresh()->push_version);
        $this->assertSame('Main Office', $device->fresh()->area_name);

        $log = AttendanceLog::query()->create([
            'device_sn' => $device->serial_number,
            'emp_pin' => $employee->emp_pin,
            'punch_time' => '2026-12-02 09:25:00',
        ]);

        $this->assertSame(0, $log->fresh()->punch_state);
        $this->assertSame(1, $log->fresh()->verify_mode);
        $this->assertTrue($log->device->is($device));
        $this->assertTrue($log->employee->is($employee));

        $daily = DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-02',
            'first_in' => '2026-12-02 09:25:00',
            'status' => AttendanceStatus::Present,
        ]);

        $this->assertSame(AttendanceStatus::Present, $daily->fresh()->status);

        $command = DeviceCommand::query()->create([
            'device_sn' => $device->serial_number,
            'command_string' => 'C:1:INFO',
        ]);

        $this->assertSame(DeviceCommandStatus::Pending, $command->fresh()->status);

        $this->expectException(QueryException::class);
        AttendanceLog::query()->create([
            'device_sn' => $device->serial_number,
            'emp_pin' => $employee->emp_pin,
            'punch_time' => '2026-12-02 09:25:00',
        ]);
    }
}
