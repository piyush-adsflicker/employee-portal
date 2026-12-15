@extends('layouts.admin')
@section('title', 'Early & Late Report')
@section('header_title', 'Punctuality: Late Arrivals & Early Logouts')

@section('content')
    <div class="max-w-7xl mx-auto space-y-4 pb-12">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Late Check-In & Early Check-Out Report</h2>
                <p class="text-sm text-slate-500 mt-1">Identify employees arriving past their shift grace period or logging
                    out early.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($records->isNotEmpty())
                    @include('admin.partials.export-button', ['label' => 'Export CSV'])
                @endif

                <a href="{{ route('admin.reports.index') }}"
                    class="px-3.5 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-semibold text-xs shadow-sm inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i> Back to Reports
                </a>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-3">
            <form action="{{ route('admin.reports.attendance.early-late') }}" method="GET"
                class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">From Date</label>
                    <input type="date" name="from_date" value="{{ $fromDate }}"
                        class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ $toDate }}"
                        class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Employee</label>
                    <select name="employee_id" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm">
                        <option value="">All Employees</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}" {{ $empId == $emp->id ? 'selected' : '' }}>
                                {{ $emp->emp_name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit"
                    class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold">Filter</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto max-h-[600px] overflow-y-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200 sticky top-0">
                        <tr>
                            <th class="px-4 py-2 font-semibold">Date</th>
                            <th class="px-4 py-2 font-semibold">Employee</th>
                            <th class="px-4 py-2 font-semibold text-center">Check In</th>
                            <th class="px-4 py-2 font-semibold text-center">Late By</th>
                            <th class="px-4 py-2 font-semibold text-center">Check Out</th>
                            <th class="px-4 py-2 font-semibold text-center">Early Logout By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($records as $att)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-mono text-xs text-slate-600">
                                    {{ $att->attendance_date->format('d M Y') }}</td>
                                <td class="px-4 py-2.5">
                                    <p class="font-bold text-slate-800">{{ $att->employee->emp_name }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $att->employee->emp_id }} &bull;
                                        {{ $att->shift->shift_name ?? 'N/A' }}</p>
                                </td>
                                <td class="px-4 py-2.5 text-center font-mono text-xs">
                                    {{ $att->check_in_time ? $att->check_in_time->format('h:i A') : '--' }}</td>
                                <td class="px-4 py-2.5 text-center">
                                    @if ($att->late_minutes > 0)
                                        <span
                                            class="px-2 py-0.5 bg-amber-50 text-amber-700 rounded font-bold text-xs">{{ $att->late_minutes }}
                                            mins</span>
                                    @else
                                        <span class="text-slate-300">--</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-center font-mono text-xs">
                                    {{ $att->check_out_time ? $att->check_out_time->format('h:i A') : '--' }}</td>
                                <td class="px-4 py-2.5 text-center">
                                    @if ($att->early_logout_minutes > 0)
                                        <span
                                            class="px-2 py-0.5 bg-rose-50 text-rose-700 rounded font-bold text-xs">{{ $att->early_logout_minutes }}
                                            mins</span>
                                    @else
                                        <span class="text-slate-300">--</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-slate-400">No late check-ins or early
                                    logouts found for this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
