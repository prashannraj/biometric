<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\DeviceCommandStatus;
use App\Models\AttendanceLog;
use App\Models\DailyAttendance;
use App\Models\Device;
use App\Models\DeviceCommand;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmsPushTest extends TestCase
{
    use RefreshDatabase;

    public function test_handshake_requires_sn_and_returns_device_configuration(): void
    {
        $this->get('/iclock/cdata')
            ->assertStatus(400)
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

        $response = $this->get('/iclock/cdata?SN=ZK-TEST-001&pushver=2.4.1');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

        $expected = implode("\n", [
            'GET OPTION FROM: ZK-TEST-001',
            'Stamp=9999',
            'OpStamp=9999',
            'ErrorDelay=60',
            'Delay=10',
            'TransTimes=00:00;14:05',
            'TransInterval=1',
            'TransFlag=1111000000',
            'Realtime=1',
            'Encrypt=0',
        ]);

        $this->assertSame($expected, $response->getContent());

        $device = Device::query()->where('serial_number', 'ZK-TEST-001')->first();
        $this->assertNotNull($device);
        $this->assertSame('2.4.1', $device->push_version);
        $this->assertNotNull($device->ip_address);
        $this->assertNotNull($device->last_heartbeat_at);
    }

    public function test_attlog_ingestion_prevents_duplicates_and_calculates_present_attendance(): void
    {
        $this->seed(DatabaseSeeder::class);

        $body = implode("\n", [
            "1001\t2026-12-02 09:40:00\t0\t1\t0",
            "1001\t2026-12-02 17:25:00\t1\t1\t0",
        ]);

        $this->call(
            'POST',
            '/iclock/cdata?SN=ZK-TEST-001&table=ATTLOG&Stamp=9999',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'text/plain'],
            $body
        )->assertOk()->assertSeeText('OK: 2');

        // Re-sending the exact same batch must not create duplicate rows.
        $this->call(
            'POST',
            '/iclock/cdata?SN=ZK-TEST-001&table=ATTLOG&Stamp=9999',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'text/plain'],
            $body
        )->assertOk()->assertSeeText('OK: 2');

        $this->assertSame(2, AttendanceLog::query()->count());

        $daily = DailyAttendance::query()
            ->whereHas('employee', fn ($q) => $q->where('emp_pin', '1001'))
            ->whereDate('attendance_date', '2026-12-02')
            ->firstOrFail();

        $this->assertSame(AttendanceStatus::Present, $daily->status);
        $this->assertSame('09:40:00', $daily->first_in?->format('H:i:s'));
        $this->assertSame('17:25:00', $daily->last_out?->format('H:i:s'));
        $this->assertSame(0, $daily->late_minutes);
        $this->assertSame(0, $daily->early_leave_minutes);
        $this->assertSame(0, $daily->overtime_minutes);
        $this->assertSame(465, $daily->worked_minutes);
    }

    public function test_attlog_ingestion_calculates_late_overtime_and_early_leave(): void
    {
        $this->seed(DatabaseSeeder::class);

        $body = implode("\n", [
            "1001\t2026-12-02 10:00:00\t0\t1\t",
            "1001\t2026-12-02 18:30:00\t1\t1\t",
            "1002\t2026-12-02 09:20:00\t0\t1\t",
            "1002\t2026-12-02 17:00:00\t1\t1\t",
        ]);

        $this->call(
            'POST',
            '/iclock/cdata?SN=ZK-TEST-002&table=ATTLOG',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'text/plain'],
            $body
        )->assertOk()->assertSeeText('OK: 4');

        $daily1001 = DailyAttendance::query()
            ->whereHas('employee', fn ($q) => $q->where('emp_pin', '1001'))
            ->whereDate('attendance_date', '2026-12-02')
            ->firstOrFail();

        $this->assertSame(AttendanceStatus::Late, $daily1001->status);
        $this->assertSame(30, $daily1001->late_minutes);
        $this->assertSame(0, $daily1001->early_leave_minutes);
        $this->assertSame(60, $daily1001->overtime_minutes);
        $this->assertSame(510, $daily1001->worked_minutes);

        $daily1002 = DailyAttendance::query()
            ->whereHas('employee', fn ($q) => $q->where('emp_pin', '1002'))
            ->whereDate('attendance_date', '2026-12-02')
            ->firstOrFail();

        $this->assertSame(AttendanceStatus::Present, $daily1002->status);
        $this->assertSame(0, $daily1002->late_minutes);
        $this->assertSame(30, $daily1002->early_leave_minutes);
        $this->assertSame(0, $daily1002->overtime_minutes);
        $this->assertSame(460, $daily1002->worked_minutes);
    }

    public function test_getrequest_and_devicecmd_lifecycle(): void
    {
        $sn = 'ZK-CMD-001';

        $this->get("/iclock/getrequest?SN={$sn}")
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSeeText('OK');

        $commands = [];
        for ($i = 1; $i <= 12; $i++) {
            $commands[] = DeviceCommand::query()->create([
                'device_sn' => $sn,
                'command_string' => "INFO_{$i}",
            ]);
        }

        $otherCommand = DeviceCommand::query()->create([
            'device_sn' => 'ZK-OTHER-999',
            'command_string' => 'REBOOT',
        ]);

        $pollResponse = $this->get("/iclock/getrequest?SN={$sn}");
        $pollResponse->assertOk();

        $expectedLines = [];
        for ($i = 0; $i < 10; $i++) {
            $expectedLines[] = "C:{$commands[$i]->id}:INFO_" . ($i + 1);
        }
        $this->assertSame(implode("\n", $expectedLines), $pollResponse->getContent());

        for ($i = 0; $i < 10; $i++) {
            $refreshed = $commands[$i]->fresh();
            $this->assertSame(DeviceCommandStatus::Sent, $refreshed->status);
            $this->assertNotNull($refreshed->sent_at);
        }

        $this->assertSame(DeviceCommandStatus::Pending, $commands[10]->fresh()->status);
        $this->assertSame(DeviceCommandStatus::Pending, $commands[11]->fresh()->status);
        $this->assertSame(DeviceCommandStatus::Pending, $otherCommand->fresh()->status);

        $cmdResultBody = implode("\n", [
            "ID={$commands[0]->id}&Return=0&CMD=INFO_1",
            "ID={$commands[1]->id}&Return=-1&CMD=INFO_2",
        ]);

        $this->call(
            'POST',
            "/iclock/devicecmd?SN={$sn}",
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'text/plain'],
            $cmdResultBody
        )->assertOk()->assertSeeText('OK');

        $firstCmd = $commands[0]->fresh();
        $this->assertSame(DeviceCommandStatus::Executed, $firstCmd->status);
        $this->assertSame(0, $firstCmd->return_code);
        $this->assertNotNull($firstCmd->executed_at);

        $secondCmd = $commands[1]->fresh();
        $this->assertSame(DeviceCommandStatus::Failed, $secondCmd->status);
        $this->assertSame(-1, $secondCmd->return_code);
        $this->assertNotNull($secondCmd->executed_at);
    }
}
