<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Designation;
use App\Models\LeaveCategory;
use App\Models\OfficeSetting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MasterSetupSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        OfficeSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'office_name' => 'Appan Technology Demo Office',
                'address' => 'Janakpur, Madhesh Province, Nepal',
                'phone' => '+977-41-550123',
                'email' => 'info@appantechnology.com.np',
            ]
        );

        $designations = [
            ['title' => 'Manager', 'level' => 'L1'],
            ['title' => 'IT Officer', 'level' => 'L2'],
            ['title' => 'Accountant', 'level' => 'L2'],
            ['title' => 'Assistant', 'level' => 'L3'],
        ];

        foreach ($designations as $data) {
            Designation::query()->updateOrCreate(
                ['title' => $data['title']],
                ['level' => $data['level']]
            );
        }

        $leaveCategories = [
            ['name' => 'Sick Leave', 'code' => 'SL', 'days_per_year' => 12, 'is_paid' => true],
            ['name' => 'Casual Leave', 'code' => 'CL', 'days_per_year' => 12, 'is_paid' => true],
            ['name' => 'Earned Leave', 'code' => 'EL', 'days_per_year' => 18, 'is_paid' => true],
            ['name' => 'Maternity Leave', 'code' => 'ML', 'days_per_year' => 90, 'is_paid' => true],
            ['name' => 'Leave Without Pay', 'code' => 'LWP', 'days_per_year' => 0, 'is_paid' => false],
        ];

        foreach ($leaveCategories as $data) {
            LeaveCategory::query()->updateOrCreate(
                ['code' => $data['code']],
                [
                    'name' => $data['name'],
                    'days_per_year' => $data['days_per_year'],
                    'is_paid' => $data['is_paid'],
                ]
            );
        }
    }
}
