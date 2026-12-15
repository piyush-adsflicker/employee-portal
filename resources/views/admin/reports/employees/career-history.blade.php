@extends('layouts.admin')
@section('title', 'Career History Report')
@section('header_title', 'Employee Career History Report')

@section('content')
    <div class="max-w-7xl mx-auto space-y-4 pb-12">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Career Lifecycle & Milestones</h2>
                <p class="text-sm text-slate-500 mt-1">Audit joinings, confirmations, promotions, appraisals, and exits
                    across the organization.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($timelines->isNotEmpty())
                    @include('admin.partials.export-button')
                @endif

                <a href="{{ route('admin.reports.index') }}"
                    class="px-3.5 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-semibold text-xs shadow-sm inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i> Back to Reports
                </a>
            </div>
            </a>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-3">
            <form action="{{ route('admin.reports.employees.career') }}" method="GET"
                class="flex flex-wrap items-end gap-3">
                <div class="w-full sm:w-64">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Employee</label>
                    <select name="employee_id"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm">
                        <option value="">All Employees</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}" {{ $selectedEmpId == $emp->id ? 'selected' : '' }}>
                                {{ $emp->emp_name }} ({{ $emp->emp_id }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-full sm:w-48">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Event Category</label>
                    <select name="event_type"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm">
                        <option value="">All Categories</option>
                        @foreach (['Joining', 'Promotion', 'Appraisal', 'Performance', 'Asset', 'Warning', 'Note', 'Exit'] as $type)
                            <option value="{{ $type }}" {{ $eventType == $type ? 'selected' : '' }}>
                                {{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit"
                    class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold shadow-sm">Filter</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2 font-semibold">Event Date</th>
                            <th class="px-3 py-2 font-semibold">Employee</th>
                            <th class="px-3 py-2 font-semibold">Category</th>
                            <th class="px-3 py-2 font-semibold">Milestone Title</th>
                            <th class="px-3 py-2 font-semibold">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($timelines as $item)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-4 py-2.5 font-mono text-xs text-slate-600 whitespace-nowrap">
                                    {{ $item->event_date->format('d M Y') }}</td>
                                <td class="px-4 py-2.5">
                                    <p class="font-bold text-slate-800">{{ $item->employee->emp_name ?? 'N/A' }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $item->employee->emp_id ?? '' }} &bull;
                                        {{ $item->employee->department->dept_name ?? 'N/A' }}</p>
                                </td>
                                <td class="px-4 py-2.5">
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700">{{ $item->event_type }}</span>
                                </td>
                                <td class="px-4 py-2.5 font-bold text-slate-800">{{ $item->title }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-600 max-w-md">{{ $item->description }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-slate-400">No career timeline
                                    milestones found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($timelines->hasPages())
                <div class="px-3 py-2 border-t border-slate-100 bg-slate-50">{{ $timelines->links() }}</div>
            @endif
        </div>
    </div>
@endsection
