<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\DeviceCommandStatus;
use App\Models\AttendanceLog;
use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\Employee;
use App\Services\AttendanceCalculatorService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Throwable;

class AdmsPushController extends Controller
{
    public function __construct(
        private readonly AttendanceCalculatorService $attendanceCalculator,
    ) {}

    /**
     * Handle ZKTeco ADMS handshake (GET) and attendance/table push (POST).
     */
    public function cdata(Request $request): Response
    {
        $sn = $this->resolveSerialNumber($request);
        if ($sn === null) {
            return $this->plainTextResponse('ERROR: Missing SN', 400);
        }

        $this->touchDevice($sn, $request);

        if ($request->isMethod('GET')) {
            $lines = [
                "GET OPTION FROM: {$sn}",
                'Stamp=9999',
                'OpStamp=9999',
                'ErrorDelay=60',
                'Delay=10',
                'TransTimes=00:00;14:05',
                'TransInterval=1',
                'TransFlag=1111000000',
                'Realtime=1',
                'Encrypt=0',
            ];

            return $this->plainTextResponse(implode("\n", $lines));
        }

        $table = strtoupper(trim((string) $request->query('table', '')));
        if ($table !== 'ATTLOG') {
            return $this->plainTextResponse('OK');
        }

        $processedCount = $this->ingestAttendanceLogs($sn, (string) $request->getContent());

        return $this->plainTextResponse("OK: {$processedCount}");
    }

    /**
     * Poll pending remote commands for a device.
     */
    public function getRequest(Request $request): Response
    {
        $sn = $this->resolveSerialNumber($request);
        if ($sn === null) {
            return $this->plainTextResponse('ERROR: Missing SN', 400);
        }

        $this->touchDevice($sn, $request);

        $commands = DB::transaction(function () use ($sn) {
            $pending = DeviceCommand::query()
                ->where('device_sn', $sn)
                ->where('status', DeviceCommandStatus::Pending)
                ->orderBy('id')
                ->limit(10)
                ->get();

            if ($pending->isEmpty()) {
                return $pending;
            }

            DeviceCommand::query()
                ->whereIn('id', $pending->pluck('id'))
                ->update([
                    'status' => DeviceCommandStatus::Sent->value,
                    'sent_at' => now(),
                ]);

            return $pending;
        });

        if ($commands->isEmpty()) {
            return $this->plainTextResponse('OK');
        }

        $lines = $commands->map(
            static fn (DeviceCommand $command): string => "C:{$command->id}:{$command->command_string}"
        )->all();

        return $this->plainTextResponse(implode("\n", $lines));
    }

    /**
     * Receive execution results for previously dispatched device commands.
     */
    public function deviceCmd(Request $request): Response
    {
        $sn = $this->resolveSerialNumber($request);
        if ($sn !== null) {
            $this->touchDevice($sn, $request);
        }

        $lines = $this->splitLines((string) $request->getContent());
        $now = now();

        foreach ($lines as $line) {
            parse_str($line, $parsed);

            $rawId = $parsed['ID'] ?? $parsed['id'] ?? null;
            $rawReturn = $parsed['Return'] ?? $parsed['return'] ?? null;

            if (! is_scalar($rawId) || ! is_numeric((string) $rawId) || ! is_scalar($rawReturn) || ! is_numeric((string) $rawReturn)) {
                continue;
            }

            $commandId = (int) $rawId;
            $returnCode = (int) $rawReturn;
            $status = $returnCode === 0 ? DeviceCommandStatus::Executed : DeviceCommandStatus::Failed;

            DeviceCommand::query()
                ->where('id', $commandId)
                ->when($sn !== null, static fn ($query) => $query->where('device_sn', $sn))
                ->update([
                    'status' => $status->value,
                    'return_code' => $returnCode,
                    'executed_at' => $now,
                ]);
        }

        return $this->plainTextResponse('OK');
    }

    /**
     * Parse tab-separated ATTLOG lines, store unique logs, and recalculate daily attendance.
     */
    private function ingestAttendanceLogs(string $sn, string $rawBody): int
    {
        $lines = $this->splitLines($rawBody);
        $processedCount = 0;

        /** @var array<string, array{pin: string, date: string}> $affectedPairs */
        $affectedPairs = [];

        foreach ($lines as $line) {
            $parts = explode("\t", $line);
            $pin = trim($parts[0] ?? '');
            $punchTimeRaw = trim($parts[1] ?? '');

            if ($pin === '' || $punchTimeRaw === '') {
                continue;
            }

            try {
                $punchTime = CarbonImmutable::parse($punchTimeRaw);
            } catch (Throwable) {
                continue;
            }

            $punchState = isset($parts[2]) && trim($parts[2]) !== '' ? (int) trim($parts[2]) : 0;
            $verifyMode = isset($parts[3]) && trim($parts[3]) !== '' ? (int) trim($parts[3]) : 1;
            $workCode = isset($parts[4]) && trim($parts[4]) !== '' ? trim($parts[4]) : null;

            AttendanceLog::query()->firstOrCreate(
                [
                    'device_sn' => $sn,
                    'emp_pin' => $pin,
                    'punch_time' => $punchTime->format('Y-m-d H:i:s'),
                ],
                [
                    'punch_state' => $punchState,
                    'verify_mode' => $verifyMode,
                    'work_code' => $workCode,
                ]
            );

            $processedCount++;
            $dateString = $punchTime->toDateString();
            $affectedPairs["{$pin}|{$dateString}"] = ['pin' => $pin, 'date' => $dateString];
        }

        if ($affectedPairs !== []) {
            $pins = array_values(array_unique(array_column($affectedPairs, 'pin')));
            $employees = Employee::query()
                ->with('shift')
                ->whereIn('emp_pin', $pins)
                ->get()
                ->keyBy('emp_pin');

            foreach ($affectedPairs as $pair) {
                $employee = $employees->get($pair['pin']);
                if ($employee !== null) {
                    $this->attendanceCalculator->recalculateForEmployeeAndDate($employee, $pair['date']);
                }
            }
        }

        return $processedCount;
    }

    /**
     * Extract and validate the device serial number query parameter.
     */
    private function resolveSerialNumber(Request $request): ?string
    {
        $sn = $request->query('SN');
        if (! is_scalar($sn)) {
            return null;
        }

        $trimmed = trim((string) $sn);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * Register or update a device heartbeat record.
     */
    private function touchDevice(string $sn, Request $request): Device
    {
        $device = Device::query()->firstOrNew(['serial_number' => $sn]);
        $device->ip_address = $request->ip();

        $pushVersion = $request->query('pushver', $request->query('PushVersion'));
        if (is_scalar($pushVersion) && trim((string) $pushVersion) !== '') {
            $device->push_version = trim((string) $pushVersion);
        } elseif (! $device->exists) {
            $device->push_version = '2.4.1';
        }

        $device->last_heartbeat_at = now();
        $device->save();

        return $device;
    }

    /**
     * Split raw request text into trimmed, non-empty lines.
     *
     * @return list<string>
     */
    private function splitLines(string $rawBody): array
    {
        $split = preg_split('/\r\n|\r|\n/', $rawBody);
        if ($split === false) {
            return [];
        }

        $lines = [];
        foreach ($split as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '') {
                $lines[] = $trimmed;
            }
        }

        return $lines;
    }

    /**
     * Build a plain-text HTTP response for ZKTeco ADMS devices.
     */
    private function plainTextResponse(string $body, int $status = 200): Response
    {
        return response($body, $status, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
