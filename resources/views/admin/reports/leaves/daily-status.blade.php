@extends('layouts.admin')
@section('title', 'Daily Leave Status')
@section('header_title', 'Daily Leave Status')

@section('content')
    <div class="max-w-7xl mx-auto space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-2">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Daily Leave Status</h2>
                <p class="text-sm text-slate-500 mt-1">See which employees are currently on approved leave for a specific
                    date.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($leaves->isNotEmpty())
                    @include('admin.partials.export-button')
                @endif

                <a href="{{ route('admin.reports.index') }}"
                    class="px-3.5 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-semibold text-xs shadow-sm inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i> Back to Reports
                </a>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-3">
            <form action="{{ route('admin.reports.leaves.daily') }}" method="GET" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Select
                        Date</label>
                    <div class="relative">
                        <i class="fa-regular fa-calendar absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="date" name="date" value="{{ $targetDate }}" required
                            class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 font-semibold text-slate-700">
                    </div>
                </div>
                <button type="submit"
                    class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold shadow-sm transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-filter"></i> Check Status
                </button>
            </form>
        </div>

        <!-- Summary Stats -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-3">
                <div
                    class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shrink-0">
                    <i class="fa-solid fa-umbrella-beach"></i>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total on Leave</p>
                    <h3 class="text-2xl font-black text-slate-800">{{ $leaves->count() }} <span
                            class="text-sm font-semibold text-slate-500">Employees</span></h3>
                </div>
            </div>
        </div>

        <!-- Data Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-100 bg-slate-50/50">
                <h4 class="font-bold text-slate-800 text-sm">Leave Roster for
                    {{ \Carbon\Carbon::parse($targetDate)->format('F d, Y') }}</h4>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2 font-semibold">Employee</th>
                            <th class="px-4 py-2 font-semibold">Leave Type & Duration</th>
                            <th class="px-4 py-2 font-semibold">Date Range</th>
                            <th class="px-4 py-2 font-semibold">Reason</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($leaves as $leave)
                            <tr class="hover:bg-slate-50/50 transition-colors align-top">
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-2">
                                        <div
                                            class="w-9 h-9 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-xs shrink-0 overflow-hidden">
                                            @if ($leave->employee->profile_photo)
                                                <img src="{{ asset($leave->employee->profile_photo) }}"
                                                    class="w-full h-full object-cover">
                                            @else
                                                {{ substr($leave->employee->emp_name, 0, 1) }}
                                            @endif
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-800">{{ $leave->employee->emp_name }}</p>
                                            <p class="text-[11px] text-slate-500">{{ $leave->employee->emp_id }} &bull;
                                                {{ $leave->employee->department->dept_name ?? 'N/A' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <span
                                        class="px-2.5 py-1 bg-indigo-50 text-indigo-700 rounded text-xs font-bold">{{ $leave->leaveType->name ?? 'Leave' }}</span>
                                    <p class="text-[11px] font-bold text-slate-500 mt-1.5 uppercase">
                                        {{ $leave->duration_type ?? 'Full Day' }} ({{ (float) $leave->days }}d)</p>
                                </td>
                                <td class="px-3 py-2 font-medium text-slate-700">
                                    {{ $leave->start_date->format('M d, Y') }}<br>
                                    <span class="text-xs text-slate-400">to</span> {{ $leave->end_date->format('M d, Y') }}
                                </td>
                                <td class="px-3 py-2 text-slate-600 text-xs max-w-xs">
                                    {{ $leave->reason }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-12 text-center text-slate-500">
                                    <i class="fa-solid fa-mug-hot text-4xl text-slate-300 mb-3"></i>
                                    <p class="text-base font-medium">No employees are on leave on this date.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
