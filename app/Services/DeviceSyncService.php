<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DeviceCommandStatus;
use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\Employee;

class DeviceSyncService
{
    /**
     * Queue USERINFO update or delete commands to all registered ZKTeco devices.
     */
    public function syncEmployeeToAllDevices(Employee $employee): int
    {
        $serialNumbers = Device::query()->pluck('serial_number');
        if ($serialNumbers->isEmpty()) {
            return 0;
        }

        $commandString = $employee->is_active
            ? $this->buildUserInfoUpdateCommand($employee)
            : $this->buildUserInfoDeleteCommand($employee);

        $now = now();
        $rows = $serialNumbers->map(static fn (string $serialNumber): array => [
            'device_sn' => $serialNumber,
            'command_string' => $commandString,
            'status' => DeviceCommandStatus::Pending->value,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        DeviceCommand::query()->insert($rows);

        return $serialNumbers->count();
    }

    /**
     * Build a tab-delimited ADMS DATA UPDATE USERINFO command string.
     */
    public function buildUserInfoUpdateCommand(Employee $employee): string
    {
        $sanitize = static fn (?string $value): string => str_replace(["\t", "\r", "\n"], ' ', (string) $value);

        $pin = $sanitize($employee->emp_pin);
        $name = $sanitize($employee->full_name);
        $card = $sanitize($employee->card_number);

        return "DATA UPDATE USERINFO PIN={$pin}\tName={$name}\tPri={$employee->privilege}\tPasswd=\tCard={$card}\tGrp=1";
    }

    /**
     * Build an ADMS DATA DELETE USERINFO command string for inactive employees.
     */
    public function buildUserInfoDeleteCommand(Employee $employee): string
    {
        $pin = str_replace(["\t", "\r", "\n"], '', $employee->emp_pin);

        return "DATA DELETE USERINFO PIN={$pin}";
    }
}
