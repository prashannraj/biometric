@extends('layouts.app')

@section('title', 'Devices & ADMS Logs')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Devices &amp; ADMS Logs</h1>
            <p class="text-sm text-slate-500">Manage ZKTeco ADMS terminals, remote commands, and live raw punch stream.</p>
        </div>
        <form method="POST" action="{{ route('dashboard.recalculate') }}">
            @csrf
            <button type="submit" class="rounded-lg bg-indigo-600 hover:bg-indigo-700 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition">
                Recalculate Past Logs
            </button>
        </form>
    </div>

    {{-- Devices Table --}}
    <div class="w-full overflow-x-auto rounded-lg border border-slate-200 bg-white mt-4">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-base font-semibold text-slate-900">Registered ZKTeco Devices</h2>
        </div>
        <div>
            <table class="min-w-full divide-y divide-slate-200 text-sm whitespace-nowrap">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Serial Number</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Name / Area</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">IP Address</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Push Version</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Last Heartbeat</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap">Status</th>
                        <th class="px-3 py-2.5 text-xs sm:text-sm whitespace-nowrap text-right">Remote Commands</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($devices as $device)
                        <tr>
                            <td class="px-3 py-2.5 text-xs sm:text-sm font-mono font-semibold text-slate-900 whitespace-nowrap">{{ $device->serial_number }}</td>
                            <td class="px-3 py-2.5 text-xs sm:text-sm text-slate-700 whitespace-nowrap">
                                <div class="text-slate-900">{{ $device->device_name ?? 'Biometric Terminal' }}</div>
                                <div class="text-xs text-slate-400">{{ $device->area_name }}</div>
                            </td>
                            <td class="px-3 py-2.5 text-xs sm:text-sm font-mono text-slate-600 whitespace-nowrap">{{ $device->ip_address ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-xs sm:text-sm text-slate-600 whitespace-nowrap">{{ $device->push_version }}</td>
                            <td class="px-3 py-2.5 text-xs sm:text-sm text-slate-600 whitespace-nowrap">{{ $device->last_heartbeat_at ? $device->last_heartbeat_at->diffForHumans() : 'Never' }}</td>
                            <td class="px-6 py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $device->is_online ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $device->is_online ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    {{ $device->is_online ? 'Online' : 'Offline' }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <form method="POST" action="{{ route('devices.command', $device) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="sync_time">
                                        <button type="submit" class="rounded-lg bg-indigo-50 hover:bg-indigo-100 px-2.5 py-1.5 text-xs font-semibold text-indigo-700">Sync Time</button>
                                    </form>
                                    <form method="POST" action="{{ route('devices.command', $device) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="info">
                                        <button type="submit" class="rounded-lg bg-slate-100 hover:bg-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700">Info</button>
                                    </form>
                                    <form method="POST" action="{{ route('devices.command', $device) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="reboot">
                                        <button type="submit" class="rounded-lg bg-rose-50 hover:bg-rose-100 px-2.5 py-1.5 text-xs font-semibold text-rose-700">Reboot</button>
                                    </form>
                                    <form method="POST" action="{{ route('devices.command', $device) }}" onsubmit="return confirm('Queue Unlock / Clear Admin for this device?')">
                                        @csrf
                                        <input type="hidden" name="action" value="clear_admin">
                                        <button type="submit" class="rounded-lg bg-amber-50 hover:bg-amber-100 px-2.5 py-1.5 text-xs font-semibold text-amber-800">Unlock / Clear Admin</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-2.5 text-xs sm:text-sm text-center text-slate-500 whitespace-nowrap">No devices registered yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Raw ADMS Punch Logs --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Raw ADMS Punch Logs</h2>
                <p class="text-xs text-slate-500">All punches pushed via <code class="font-mono">POST /iclock/cdata</code>.</p>
            </div>
            <form method="GET" action="{{ route('devices.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="device_sn" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    <option value="">All Devices</option>
                    @foreach ($devices as $device)
                        <option value="{{ $device->serial_number }}" @selected($selectedDeviceSn === $device->serial_number)>
                            {{ $device->serial_number }}
                        </option>
                    @endforeach
                </select>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search PIN, Name, or SN..."
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                >
                <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 px-3.5 py-1.5 text-sm font-medium text-white">Filter</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-3">Punch Time</th>
                        <th class="px-6 py-3">Device SN</th>
                        <th class="px-6 py-3">EMP PIN</th>
                        <th class="px-6 py-3">Employee</th>
                        <th class="px-6 py-3">State</th>
                        <th class="px-6 py-3">Verify Mode</th>
                        <th class="px-6 py-3">Work Code</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($attendanceLogs as $log)
                        <tr>
                            <td class="px-6 py-3 font-mono text-slate-900">{{ $log->punch_time ? \App\Support\BikramSambat::toNepaliDigits(\App\Support\BikramSambat::formatBsDateTime($log->punch_time, true, 'H:i:s') ?? '') : '—' }}</td>
                            <td class="px-6 py-3 font-mono text-slate-600">{{ $log->device_sn }}</td>
                            <td class="px-6 py-3 font-mono font-semibold text-slate-900">{{ $log->emp_pin }}</td>
                            <td class="px-6 py-3">
                                @if ($log->employee)
                                    <span class="text-slate-900 font-medium">{{ $log->employee->full_name }}</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">Unassigned</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-slate-600">{{ $log->punch_state }}</td>
                            <td class="px-6 py-3 text-slate-600">{{ $log->verify_mode }}</td>
                            <td class="px-6 py-3 text-slate-500">{{ $log->work_code ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-slate-500">No raw punch logs found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($attendanceLogs->hasPages())
            <div class="px-6 py-3 border-t border-slate-200">
                {{ $attendanceLogs->links() }}
            </div>
        @endif
    </div>

    {{-- Device Command Queue --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-base font-semibold text-slate-900">Recent Device Command Queue</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-3">ID</th>
                        <th class="px-6 py-3">Device SN</th>
                        <th class="px-6 py-3">Command</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3">Result</th>
                        <th class="px-6 py-3">Sent At</th>
                        <th class="px-6 py-3">Executed At</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($recentCommands as $cmd)
                        <tr>
                            <td class="px-6 py-3 font-mono text-slate-600">#{{ $cmd->id }}</td>
                            <td class="px-6 py-3 font-mono text-slate-800">{{ $cmd->device_sn }}</td>
                            <td class="px-6 py-3 font-mono text-xs text-slate-700 break-all">{{ $cmd->command_string }}</td>
                            <td class="px-6 py-3">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium bg-slate-100 text-slate-700">
                                    {{ ucfirst($cmd->status->value) }}
                                </span>
                            </td>
                            <td class="px-6 py-3 font-mono text-xs text-slate-600">{{ $cmd->return_code === null ? '—' : 'Return='.$cmd->return_code }}</td>
                            <td class="px-6 py-3 text-xs text-slate-500">{{ $cmd->sent_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                            <td class="px-6 py-3 text-xs text-slate-500">{{ $cmd->executed_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-6 text-center text-slate-500">No commands queued yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
