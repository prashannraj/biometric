<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Designation;
use App\Models\LeaveCategory;
use App\Models\OfficeSetting;
use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterSetupController extends Controller
{
    /**
     * Display the Master Setup workspace for office profile, departments, posts, and leave categories.
     */
    public function index(): View
    {
        return view('setup.index', [
            'office' => OfficeSetting::current(),
            'departments' => Department::query()->withCount('employees')->orderBy('name')->get(),
            'designations' => Designation::query()->withCount('employees')->orderBy('title')->get(),
            'leaveCategories' => LeaveCategory::query()->withCount('leaveRequests')->orderBy('name')->get(),
            'shifts' => Shift::query()->withCount('employees')->orderBy('name')->get(),
        ]);
    }

    /**
     * Update the global office profile settings.
     */
    public function updateOffice(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'office_name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $office = OfficeSetting::query()->first() ?? new OfficeSetting();
        $office->fill([
            'office_name' => trim($validated['office_name']),
            'address' => trim($validated['address']),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'email' => isset($validated['email']) ? trim($validated['email']) : null,
        ]);
        $office->save();

        return redirect()
            ->route('setup.index')
            ->with('status', 'Office settings updated successfully.');
    }

    /**
     * Store a new department.
     */
    public function storeDepartment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:departments,code'],
        ]);

        Department::query()->create([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Department '{$validated['name']}' created.");
    }

    /**
     * Update an existing department.
     */
    public function updateDepartment(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('departments', 'code')->ignore($department->id)],
        ]);

        $department->update([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Department '{$department->name}' updated.");
    }

    /**
     * Delete a department.
     */
    public function destroyDepartment(Department $department): RedirectResponse
    {
        $name = $department->name;
        $department->delete();

        return redirect()
            ->route('setup.index')
            ->with('status', "Department '{$name}' deleted.");
    }

    /**
     * Store a new designation/post.
     */
    public function storeDesignation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'level' => ['nullable', 'string', 'max:100'],
        ]);

        Designation::query()->create([
            'title' => trim($validated['title']),
            'level' => isset($validated['level']) && trim($validated['level']) !== '' ? trim($validated['level']) : null,
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Designation '{$validated['title']}' created.");
    }

    /**
     * Update an existing designation/post.
     */
    public function updateDesignation(Request $request, Designation $designation): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'level' => ['nullable', 'string', 'max:100'],
        ]);

        $designation->update([
            'title' => trim($validated['title']),
            'level' => isset($validated['level']) && trim($validated['level']) !== '' ? trim($validated['level']) : null,
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Designation '{$designation->title}' updated.");
    }

    /**
     * Delete a designation/post.
     */
    public function destroyDesignation(Designation $designation): RedirectResponse
    {
        $title = $designation->title;
        $designation->delete();

        return redirect()
            ->route('setup.index')
            ->with('status', "Designation '{$title}' deleted.");
    }

    /**
     * Store a new leave category.
     */
    public function storeLeaveCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:leave_categories,name'],
            'code' => ['required', 'string', 'max:50', 'unique:leave_categories,code'],
            'days_per_year' => ['required', 'integer', 'min:0', 'max:366'],
            'is_paid' => ['sometimes', 'boolean'],
        ]);

        LeaveCategory::query()->create([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'days_per_year' => (int) $validated['days_per_year'],
            'is_paid' => $request->has('is_paid') ? $request->boolean('is_paid') : false,
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Leave category '{$validated['name']}' created.");
    }

    /**
     * Update an existing leave category.
     */
    public function updateLeaveCategory(Request $request, LeaveCategory $leaveCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('leave_categories', 'name')->ignore($leaveCategory->id)],
            'code' => ['required', 'string', 'max:50', Rule::unique('leave_categories', 'code')->ignore($leaveCategory->id)],
            'days_per_year' => ['required', 'integer', 'min:0', 'max:366'],
            'is_paid' => ['sometimes', 'boolean'],
        ]);

        $leaveCategory->update([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'days_per_year' => (int) $validated['days_per_year'],
            'is_paid' => $request->has('is_paid') ? $request->boolean('is_paid') : false,
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Leave category '{$leaveCategory->name}' updated.");
    }

    /**
     * Delete a leave category when unused by leave requests.
     */
    public function destroyLeaveCategory(LeaveCategory $leaveCategory): RedirectResponse
    {
        if ($leaveCategory->leaveRequests()->exists()) {
            return redirect()
                ->route('setup.index')
                ->withErrors(['leave_category' => "Cannot delete '{$leaveCategory->name}' because leave requests exist under it."]);
        }

        $name = $leaveCategory->name;
        $leaveCategory->delete();

        return redirect()
            ->route('setup.index')
            ->with('status', "Leave category '{$name}' deleted.");
    }
}
