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
use Illuminate\Support\Facades\Storage;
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
            'logo' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'thumbnail' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:1024'],
        ]);

        $office = OfficeSetting::query()->first() ?? new OfficeSetting();
        $office->fill([
            'office_name' => trim($validated['office_name']),
            'address' => trim($validated['address']),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'email' => isset($validated['email']) ? trim($validated['email']) : null,
        ]);

        // Handle logo upload: delete old file, store new one
        if ($request->hasFile('logo')) {
            $this->deleteOfficeImage($office->logo_path);
            $office->logo_path = $request->file('logo')->store('office/logos', 'public');
        }

        // Handle thumbnail upload: delete old file, store new one
        if ($request->hasFile('thumbnail')) {
            $this->deleteOfficeImage($office->thumbnail_path);
            $office->thumbnail_path = $request->file('thumbnail')->store('office/thumbnails', 'public');
        }

        $office->save();

        return redirect()
            ->route('setup.index')
            ->with('status', 'Office settings updated successfully.');
    }

    /** Delete an old office image file from storage if it exists. */
    private function deleteOfficeImage(?string $path): void
    {
        if ($path !== null && $path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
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

    /** Store a new work shift. */
    public function storeShift(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'grace_in_minutes' => ['nullable', 'integer', 'min:0'],
            'grace_out_minutes' => ['nullable', 'integer', 'min:0'],
            'overtime_after_minutes' => ['nullable', 'integer', 'min:0'],
        ]);

        Shift::query()->create([
            'name' => trim($validated['name']),
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'grace_in_minutes' => $validated['grace_in_minutes'] ?? 15,
            'grace_out_minutes' => $validated['grace_out_minutes'] ?? 10,
            'overtime_after_minutes' => $validated['overtime_after_minutes'] ?? 30,
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Shift '{$validated['name']}' created.");
    }

    /** Update an existing work shift. */
    public function updateShift(Request $request, Shift $shift): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'grace_in_minutes' => ['nullable', 'integer', 'min:0'],
            'grace_out_minutes' => ['nullable', 'integer', 'min:0'],
            'overtime_after_minutes' => ['nullable', 'integer', 'min:0'],
        ]);

        $shift->update([
            'name' => trim($validated['name']),
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'grace_in_minutes' => $validated['grace_in_minutes'] ?? $shift->grace_in_minutes,
            'grace_out_minutes' => $validated['grace_out_minutes'] ?? $shift->grace_out_minutes,
            'overtime_after_minutes' => $validated['overtime_after_minutes'] ?? $shift->overtime_after_minutes,
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Shift '{$shift->name}' updated.");
    }

    /** Delete a shift if unused by employees. */
    public function destroyShift(Shift $shift): RedirectResponse
    {
        if ($shift->employees()->exists()) {
            return redirect()
                ->route('setup.index')
                ->withErrors(['shift' => "Cannot delete '{$shift->name}' because employees are assigned to it."]);
        }

        $name = $shift->name;
        $shift->delete();

        return redirect()
            ->route('setup.index')
            ->with('status', "Shift '{$name}' deleted.");
    }
}
