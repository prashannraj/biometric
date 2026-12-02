@extends('layouts.app')

@section('title', 'Master Setup')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Master Setup &amp; HR Configuration</h1>
        <p class="text-sm text-slate-500">Configure Office Profile, Departments, Employee Posts (Designations), and Leave Categories.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Office Profile Settings --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900 mb-1">Office Settings</h2>
            <p class="text-xs text-slate-500 mb-4">Dynamically shown in the top header across the entire application.</p>

            <form method="POST" action="{{ route('setup.office.update') }}" class="space-y-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label for="office_name" class="block text-xs font-medium text-slate-700 mb-1">Office Name *</label>
                    <input id="office_name" name="office_name" type="text" value="{{ old('office_name', $office->office_name) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="address" class="block text-xs font-medium text-slate-700 mb-1">Address *</label>
                    <input id="address" name="address" type="text" value="{{ old('address', $office->address) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="office_phone" class="block text-xs font-medium text-slate-700 mb-1">Phone</label>
                        <input id="office_phone" name="phone" type="text" value="{{ old('phone', $office->phone) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="office_email" class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                        <input id="office_email" name="email" type="email" value="{{ old('email', $office->email) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-2 text-sm font-semibold text-white">
                    Save Office Profile
                </button>
            </form>
        </div>

        {{-- Departments CRUD --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm" x-data="{ editDept: null }">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Departments</h2>

            <form method="POST" action="{{ route('setup.departments.store') }}" class="flex flex-wrap gap-2 mb-4">
                @csrf
                <input name="name" type="text" required placeholder="Department Name" class="flex-1 min-w-[140px] rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <input name="code" type="text" required placeholder="Code (e.g. FIN)" class="w-32 rounded-lg border border-slate-300 px-3 py-1.5 text-sm uppercase">
                <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 px-3.5 py-1.5 text-sm font-medium text-white">Add</button>
            </form>

            <div class="divide-y divide-slate-200">
                @foreach ($departments as $department)
                    <div class="py-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="font-mono text-xs font-semibold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded">{{ $department->code }}</span>
                                <span class="ml-2 text-sm font-medium text-slate-800">{{ $department->name }}</span>
                                <span class="ml-1 text-xs text-slate-400">({{ $department->employees_count }})</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="editDept = editDept === {{ $department->id }} ? null : {{ $department->id }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">Edit</button>
                                <form method="POST" action="{{ route('setup.departments.destroy', $department) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-700">Delete</button>
                                </form>
                            </div>
                        </div>
                        <form x-cloak x-show="editDept === {{ $department->id }}" method="POST" action="{{ route('setup.departments.update', $department) }}" class="mt-2 flex flex-wrap gap-2">
                            @csrf
                            @method('PUT')
                            <input name="name" type="text" value="{{ $department->name }}" required class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            <input name="code" type="text" value="{{ $department->code }}" required class="w-24 rounded-lg border border-slate-300 px-2.5 py-1 text-xs uppercase">
                            <button type="submit" class="rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white">Save</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Designations / Employee Posts CRUD --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm" x-data="{ editPost: null }">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Employee Posts / Designations</h2>

            <form method="POST" action="{{ route('setup.designations.store') }}" class="flex flex-wrap gap-2 mb-4">
                @csrf
                <input name="title" type="text" required placeholder="Post Title (e.g. IT Officer)" class="flex-1 min-w-[150px] rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <input name="level" type="text" placeholder="Level (optional)" class="w-32 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-800 px-3.5 py-1.5 text-sm font-medium text-white">Add</button>
            </form>

            <div class="divide-y divide-slate-200">
                @foreach ($designations as $designation)
                    <div class="py-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="text-sm font-medium text-slate-800">{{ $designation->title }}</span>
                                @if ($designation->level)
                                    <span class="ml-1.5 text-xs text-slate-500">({{ $designation->level }})</span>
                                @endif
                                <span class="ml-1 text-xs text-slate-400">· {{ $designation->employees_count }} emp</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="editPost = editPost === {{ $designation->id }} ? null : {{ $designation->id }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">Edit</button>
                                <form method="POST" action="{{ route('setup.designations.destroy', $designation) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-700">Delete</button>
                                </form>
                            </div>
                        </div>
                        <form x-cloak x-show="editPost === {{ $designation->id }}" method="POST" action="{{ route('setup.designations.update', $designation) }}" class="mt-2 flex flex-wrap gap-2">
                            @csrf
                            @method('PUT')
                            <input name="title" type="text" value="{{ $designation->title }}" required class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            <input name="level" type="text" value="{{ $designation->level }}" class="w-28 rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            <button type="submit" class="rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white">Save</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Leave Categories CRUD --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm" x-data="{ editCat: null }">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Leave Categories</h2>

            <form method="POST" action="{{ route('setup.leave-categories.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 mb-4 items-center">
                @csrf
                <input name="name" type="text" required placeholder="Category Name" class="sm:col-span-2 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <input name="code" type="text" required placeholder="Code" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm uppercase">
                <input name="days_per_year" type="number" min="0" value="12" required class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 sm:col-span-2">
                    <input type="hidden" name="is_paid" value="0">
                    <input type="checkbox" name="is_paid" value="1" checked class="rounded border-slate-300 text-indigo-600">
                    <span>Paid Leave</span>
                </label>
                <button type="submit" class="sm:col-span-2 rounded-lg bg-slate-900 hover:bg-slate-800 px-3.5 py-1.5 text-sm font-medium text-white">Add Category</button>
            </form>

            <div class="divide-y divide-slate-200">
                @foreach ($leaveCategories as $category)
                    <div class="py-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="font-mono text-xs font-semibold text-sky-700 bg-sky-50 px-2 py-0.5 rounded">{{ $category->code }}</span>
                                <span class="ml-2 text-sm font-medium text-slate-800">{{ $category->name }}</span>
                                <span class="ml-1 text-xs text-slate-500">({{ $category->days_per_year }}d/yr · {{ $category->is_paid ? 'Paid' : 'Unpaid' }})</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="editCat = editCat === {{ $category->id }} ? null : {{ $category->id }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">Edit</button>
                                <form method="POST" action="{{ route('setup.leave-categories.destroy', $category) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-700">Delete</button>
                                </form>
                            </div>
                        </div>
                        <form x-cloak x-show="editCat === {{ $category->id }}" method="POST" action="{{ route('setup.leave-categories.update', $category) }}" class="mt-2 flex flex-wrap gap-2 items-center">
                            @csrf
                            @method('PUT')
                            <input name="name" type="text" value="{{ $category->name }}" required class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            <input name="code" type="text" value="{{ $category->code }}" required class="w-20 rounded-lg border border-slate-300 px-2.5 py-1 text-xs uppercase">
                            <input name="days_per_year" type="number" min="0" value="{{ $category->days_per_year }}" required class="w-16 rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            <label class="inline-flex items-center gap-1 text-xs">
                                <input type="hidden" name="is_paid" value="0">
                                <input type="checkbox" name="is_paid" value="1" @checked($category->is_paid)>
                                <span>Paid</span>
                            </label>
                            <button type="submit" class="rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white">Save</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
