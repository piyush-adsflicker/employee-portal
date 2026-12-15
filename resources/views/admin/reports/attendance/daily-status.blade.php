@extends('layouts.admin')
@section('title', 'Daily Attendance Status')
@section('header_title', 'Daily Attendance Roster')

@section('content')
    <div class="max-w-7xl mx-auto space-y-5 pb-12">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Daily Attendance Status</h2>
                <p class="text-sm text-slate-500 mt-1">Organization-wide attendance summary for
                    {{ \Carbon\Carbon::parse($targetDate)->format('l, d F Y') }}.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($roster->isNotEmpty())
                    @include('admin.partials.export-button')
                @endif

                <a href="{{ route('admin.reports.index') }}"
                    class="px-3.5 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-semibold text-xs shadow-sm inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i> Back to Reports
                </a>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-4">
            <form action="{{ route('admin.reports.attendance.daily') }}" method="GET"
                class="flex flex-wrap items-end gap-4">
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Select Date</label>
                    <div class="relative">
                        <i class="fa-regular fa-calendar absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="date" name="date" value="{{ $targetDate }}"
                            class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-semibold focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Department</label>
                    <select name="department_id"
                        class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                        <option value="">All Departments</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}" {{ $deptId == $dept->id ? 'selected' : '' }}>
                                {{ $dept->dept_name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit"
                    class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold shadow-sm transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-filter"></i> Apply
                </button>
            </form>
        </div>

        <!-- ZOHO STYLE SUMMARY WIDGET -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50">
                <h4 class="font-bold text-slate-800 text-sm">Attendance Summary</h4>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-8 lg:gap-16">
                <!-- Left Side: Metric List -->
                <div class="space-y-4">
                    <div class="flex justify-between items-center py-1">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-slate-300"></span>
                            <span class="text-sm font-semibold text-slate-600">Total Users</span>
                        </div>
                        <span class="text-base font-bold text-slate-800">{{ $summary['total'] }}</span>
                    </div>

                    <div class="flex justify-between items-center py-1 border-t border-slate-50 pt-3">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-emerald-400"></span>
                            <span class="text-sm font-semibold text-slate-600">Present (Full Day)</span>
                        </div>
                        <span class="text-base font-bold text-slate-800">{{ $summary['present'] }}</span>
                    </div>

                    <div class="flex justify-between items-center py-1 border-t border-slate-50 pt-3">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-amber-400"></span>
                            <span class="text-sm font-semibold text-slate-600">Late / Half Day</span>
                        </div>
                        <span
                            class="text-base font-bold text-slate-800">{{ $summary['late'] + $summary['half_day'] }}</span>
                    </div>

                    <div class="flex justify-between items-center py-1 border-t border-slate-50 pt-3">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-blue-400"></span>
                            <span class="text-sm font-semibold text-slate-600">On Leave</span>
                        </div>
                        <span class="text-base font-bold text-slate-800">{{ $summary['on_leave'] }}</span>
                    </div>

                    <div class="flex justify-between items-center py-1 border-t border-slate-50 pt-3">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-rose-400"></span>
                            <span class="text-sm font-semibold text-slate-600">Absent</span>
                        </div>
                        <span class="text-base font-bold text-slate-800">{{ $summary['absent'] }}</span>
                    </div>

                    <div class="flex justify-between items-center py-1 border-t border-slate-50 pt-3">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-violet-400"></span>
                            <span class="text-sm font-semibold text-slate-600">Holidays</span>
                        </div>
                        <span class="text-base font-bold text-slate-800">{{ $summary['holiday'] }}</span>
                    </div>

                    <div class="flex justify-between items-center py-1 border-t border-slate-50 pt-3">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-slate-200"></span>
                            <span class="text-sm font-semibold text-slate-600">Weekend</span>
                        </div>
                        <span class="text-base font-bold text-slate-800">{{ $summary['weekend'] }}</span>
                    </div>
                </div>

                <!-- Right Side: Clean Visual Breakdown -->
                <div
                    class="bg-slate-50 rounded-2xl border border-slate-100 p-6 flex flex-col justify-center relative min-h-[200px]">
                    <h4 class="absolute top-6 left-6 text-sm font-bold text-slate-800">Current Day Status</h4>

                    <div class="mt-8 space-y-4 max-w-sm mx-auto w-full">
                        <div class="flex justify-between items-center">
                            <div class="flex items-center gap-3">
                                <span class="w-3 h-3 rounded-full bg-emerald-400"></span>
                                <span class="text-sm text-slate-600">Marked In (Present/Late)</span>
                            </div>
                            <span
                                class="text-lg font-bold text-slate-800">{{ $summary['present'] + $summary['late'] + $summary['half_day'] }}</span>
                        </div>

                        <div class="flex justify-between items-center">
                            <div class="flex items-center gap-3">
                                <span class="w-3 h-3 rounded-full bg-rose-400"></span>
                                <span class="text-sm text-slate-600">Marked Absent</span>
                            </div>
                            <span class="text-lg font-bold text-slate-800">{{ $summary['absent'] }}</span>
                        </div>

                        <div class="flex justify-between items-center">
                            <div class="flex items-center gap-3">
                                <span class="w-3 h-3 rounded-full bg-amber-400"></span>
                                <span class="text-sm text-slate-600">Yet to check-in (Unmarked)</span>
                            </div>
                            <span class="text-lg font-bold text-slate-800">{{ $summary['unmarked'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detailed Roster Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                <h4 class="font-bold text-slate-800 text-sm">Detailed Employee Roster</h4>
            </div>
            <div class="overflow-x-auto max-h-[600px] overflow-y-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200 sticky top-0 z-10">
                        <tr>
                            <th class="px-4 py-2 font-semibold">Employee</th>
                            <th class="px-4 py-2 font-semibold">Department</th>
                            <th class="px-4 py-2 font-semibold text-center">Check In</th>
                            <th class="px-4 py-2 font-semibold text-center">Check Out</th>
                            <th class="px-4 py-2 font-semibold text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($roster as $row)
                            @php
                                $badge = 'bg-slate-100 text-slate-600 border-slate-200';
                                if ($row['status'] === 'Present') {
                                    $badge = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                } elseif (in_array($row['status'], ['Late', 'Half Day'])) {
                                    $badge = 'bg-amber-50 text-amber-700 border-amber-200';
                                } elseif (in_array($row['status'], ['Leave', 'On Leave'])) {
                                    $badge = 'bg-blue-50 text-blue-700 border-blue-200';
                                } elseif ($row['status'] === 'Absent') {
                                    $badge = 'bg-rose-50 text-rose-700 border-rose-200';
                                } elseif ($row['status'] === 'Holiday') {
                                    $badge = 'bg-violet-50 text-violet-700 border-violet-200';
                                } elseif ($row['status'] === 'Unmarked') {
                                    $badge = 'bg-slate-50 text-slate-400 border-slate-200 border-dashed';
                                }
                            @endphp
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-2">
                                    <p class="font-bold text-slate-800">{{ $row['employee']->emp_name }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $row['employee']->emp_id }}</p>
                                </td>
                                <td class="px-4 py-2 text-slate-600 font-medium">
                                    {{ $row['employee']->department->dept_name ?? 'N/A' }}
                                </td>
                                <td class="px-4 py-2 text-center font-mono text-xs font-bold text-slate-700">
                                    {{ $row['check_in'] }}</td>
                                <td class="px-4 py-2 text-center font-mono text-xs font-bold text-slate-700">
                                    {{ $row['check_out'] }}</td>
                                <td class="px-4 py-2 text-right">
                                    <span
                                        class="px-3 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider border {{ $badge }}">
                                        {{ $row['status'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
