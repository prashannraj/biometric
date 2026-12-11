<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\DeviceCommandStatus;
use App\Models\AttendanceLog;
use App\Models\Device;
use App\Models\DeviceCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeviceController extends Controller
{
    /**
     * Display connected ZKTeco devices, command queue, and live ADMS punch logs.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $deviceSn = trim((string) $request->query('device_sn', ''));

        $devices = Device::query()
            ->orderByDesc('last_heartbeat_at')
            ->orderBy('serial_number')
            ->get();

        $logsQuery = AttendanceLog::query()
            ->with(['employee', 'device'])
            ->orderByDesc('punch_time')
            ->orderByDesc('id');

        if ($deviceSn !== '') {
            $logsQuery->where('device_sn', $deviceSn);
        }

        if ($search !== '') {
            $logsQuery->where(function ($query) use ($search): void {
                $query->where('emp_pin', 'like', "%{$search}%")
                    ->orWhere('device_sn', 'like', "%{$search}%")
                    ->orWhereHas('employee', static function ($employeeQuery) use ($search): void {
                        $employeeQuery->where('full_name', 'like', "%{$search}%")
                            ->orWhere('sanket_number', 'like', "%{$search}%");
                    });
            });
        }

        $recentCommands = DeviceCommand::query()
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return view('devices.index', [
            'devices' => $devices,
            'attendanceLogs' => $logsQuery->paginate(30)->withQueryString(),
            'recentCommands' => $recentCommands,
            'search' => $search,
            'selectedDeviceSn' => $deviceSn,
        ]);
    }

    /**
     * Queue a remote ADMS command for a specific device.
     */
    public function sendCommand(Request $request, Device $device): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'in:sync_time,reboot,info,clear_admin'],
        ]);

        $commandString = match ($validated['action']) {
            'sync_time' => 'SET OPTION DateTime='.now()->format('Y-m-d H:i:s'),
            'reboot' => 'REBOOT',
            'info' => 'INFO',
            'clear_admin' => 'CLEAR ADMIN',
        };

        DeviceCommand::query()->create([
            'device_sn' => $device->serial_number,
            'command_string' => $commandString,
            'status' => DeviceCommandStatus::Pending,
        ]);

        $statusMessage = $validated['action'] === 'clear_admin'
            ? "Unlock / Clear Admin command queued for device {$device->serial_number}."
            : "Queued '{$commandString}' command for device {$device->serial_number}.";

        return redirect()
            ->back(fallback: route('dashboard'))
            ->with('status', $statusMessage);
    }
}
