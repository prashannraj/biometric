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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_routes_require_authentication(): void
    {
        $device = Device::query()->create(['serial_number' => 'ZK-AUTH-01']);

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->post('/employees', [])->assertRedirect(route('login'));
        $this->post("/devices/{$device->id}/command", ['action' => 'info'])->assertRedirect(route('login'));
        $this->get('/attendance/export')->assertRedirect(route('login'));
    }

    public function test_device_is_online_accessor_checks_120_second_window(): void
    {
        $onlineDevice = Device::query()->create([
            'serial_number' => 'ZK-ON-01',
            'last_heartbeat_at' => now()->subSeconds(30),
        ]);

        $offlineDevice = Device::query()->create([
            'serial_number' => 'ZK-OFF-01',
            'last_heartbeat_at' => now()->subSeconds(180),
        ]);

        $neverSeenDevice = Device::query()->create([
            'serial_number' => 'ZK-NEVER-01',
            'last_heartbeat_at' => null,
        ]);

        $this->assertTrue($onlineDevice->is_online);
        $this->assertFalse($offlineDevice->is_online);
        $this->assertFalse($neverSeenDevice->is_online);
    }

    public function test_dashboard_displays_kpis_devices_attendance_and_logs(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'admin@biotime.local')->firstOrFail();

        $onlineDevice = Device::query()->create([
            'serial_number' => 'ZK-LOBBY-01',
            'device_name' => 'Main Lobby',
            'ip_address' => '192.168.1.50',
            'last_heartbeat_at' => now()->subSeconds(15),
        ]);

        Device::query()->create([
            'serial_number' => 'ZK-GATE-02',
            'device_name' => 'Back Gate',
            'last_heartbeat_at' => now()->subMinutes(10),
        ]);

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
            'first_in' => "{$today} 10:00:00",
            'late_minutes' => 30,
            'status' => AttendanceStatus::Late,
        ]);

        AttendanceLog::query()->create([
            'device_sn' => $onlineDevice->serial_number,
            'emp_pin' => '1001',
            'punch_time' => "{$today} 09:30:00",
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('ZK-LOBBY-01')
            ->assertSee('ZK-GATE-02')
            ->assertSee('Online')
            ->assertSee('Offline')
            ->assertSee('Aarav Sharma')
            ->assertSee('Sita Thapa');
    }

    public function test_store_employee_creates_employee_and_queues_userinfo_for_all_devices(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'admin@biotime.local')->firstOrFail();
        $department = Department::query()->firstOrFail();
        $shift = Shift::query()->firstOrFail();

        Device::query()->create(['serial_number' => 'ZK-DEV-A']);
        Device::query()->create(['serial_number' => 'ZK-DEV-B']);

        $response = $this->actingAs($admin)->post('/employees', [
            'emp_pin' => '1003',
            'full_name_en' => 'Nabin Gurung',
            'full_name_ne' => 'नबिन गुरुङ',
            'email' => 'nabin@biotime.local',
            'phone' => '9800001003',
            'department_id' => $department->id,
            'shift_id' => $shift->id,
            'card_number' => '0001003',
            'privilege' => 0,
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('employees', [
            'emp_pin' => '1003',
            'full_name' => 'Nabin Gurung',
            'full_name_en' => 'Nabin Gurung',
            'full_name_ne' => 'नबिन गुरुङ',
            'card_number' => '0001003',
            'is_active' => 1,
        ]);

        $expectedCmd = "DATA UPDATE USERINFO PIN=1003\tName=Nabin Gurung\tPri=0\tPasswd=\tCard=0001003\tGrp=1";

        $this->assertDatabaseHas('device_commands', [
            'device_sn' => 'ZK-DEV-A',
            'command_string' => $expectedCmd,
            'status' => DeviceCommandStatus::Pending->value,
        ]);

        $this->assertDatabaseHas('device_commands', [
            'device_sn' => 'ZK-DEV-B',
            'command_string' => $expectedCmd,
            'status' => DeviceCommandStatus::Pending->value,
        ]);
    }

    public function test_send_device_command_queues_sync_time_reboot_and_info(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'admin@biotime.local')->firstOrFail();
        $device = Device::query()->create(['serial_number' => 'ZK-CMD-99']);

        $this->actingAs($admin)
            ->post("/devices/{$device->id}/command", ['action' => 'sync_time'])
            ->assertRedirect(route('dashboard'));

        $syncCommand = DeviceCommand::query()->where('device_sn', 'ZK-CMD-99')->latest('id')->firstOrFail();
        $this->assertStringStartsWith('SET OPTION DateTime=', $syncCommand->command_string);
        $this->assertSame(DeviceCommandStatus::Pending, $syncCommand->status);

        $this->actingAs($admin)
            ->post("/devices/{$device->id}/command", ['action' => 'reboot'])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('device_commands', [
            'device_sn' => 'ZK-CMD-99',
            'command_string' => 'REBOOT',
            'status' => DeviceCommandStatus::Pending->value,
        ]);

        $this->actingAs($admin)
            ->post("/devices/{$device->id}/command", ['action' => 'info'])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('device_commands', [
            'device_sn' => 'ZK-CMD-99',
            'command_string' => 'INFO',
            'status' => DeviceCommandStatus::Pending->value,
        ]);

        $this->actingAs($admin)
            ->post("/devices/{$device->id}/command", ['action' => 'invalid_action'])
            ->assertSessionHasErrors('action');
    }

    public function test_export_csv_downloads_filtered_daily_attendance(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'admin@biotime.local')->firstOrFail();
        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();

        DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-01',
            'first_in' => '2026-12-01 09:32:00',
            'last_out' => '2026-12-01 17:35:00',
            'worked_minutes' => 483,
            'status' => AttendanceStatus::Present,
        ]);

        $response = $this->actingAs($admin)->get('/attendance/export?date=2026-12-01');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('EMP PIN', $csv);
        // The exported row is dated in Bikram Sambat (AD 2026-12-01 === BS 2083-08-15).
        $this->assertStringContainsString('2083-08-15,,1001,"Aarav Sharma",,,Engineering,"Day Shift",09:32:00,17:35:00,0,0,0,483,Present', $csv);
        $this->assertStringContainsString('Present', $csv);
    }
}
