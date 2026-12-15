@extends('layouts.admin')
@section('title', 'Loss of Pay Details')
@section('header_title', 'Loss of Pay (LOP) Report')

@section('content')
    <div class="max-w-7xl mx-auto space-y-4 pb-12">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-2">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Loss of Pay (LOP) Details</h2>
                <p class="text-sm text-slate-500 mt-1">Review finalized absence data and pay deductions for generated payroll
                    months.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($lopRecords->isNotEmpty())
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
            <form action="{{ route('admin.reports.leaves.lop') }}" method="GET" class="flex flex-wrap items-end gap-4">
                @if ($generatedPeriods->isEmpty())
                    <div class="text-sm text-slate-500 font-semibold py-2">No payroll data generated yet.</div>
                @else
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Generated
                            Month</label>
                        <select name="month"
                            class="px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 font-semibold text-slate-700">
                            @foreach ($generatedPeriods->unique('month') as $period)
                                <option value="{{ $period->month }}" {{ $period->month == $month ? 'selected' : '' }}>
                                    {{ date('F', mktime(0, 0, 0, $period->month, 1)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Year</label>
                        <select name="year"
                            class="px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 font-semibold text-slate-700">
                            @foreach ($generatedPeriods->unique('year') as $period)
                                <option value="{{ $period->year }}" {{ $period->year == $year ? 'selected' : '' }}>
                                    {{ $period->year }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit"
                        class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold shadow-sm transition-colors flex items-center gap-2">
                        <i class="fa-solid fa-filter"></i> View Report
                    </button>
                @endif
            </form>
        </div>

        <!-- Data Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden mt-4">
            <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                <h4 class="font-bold text-slate-800 text-sm">LOP Records for {{ date('F', mktime(0, 0, 0, $month, 1)) }}
                    {{ $year }}</h4>
                <span
                    class="text-xs text-slate-500 font-semibold border border-slate-200 bg-white px-3 py-1 rounded-full">{{ $lopRecords->count() }}
                    Affected Employees</span>
            </div>
            <div class="overflow-x-auto max-h-120 overflow-y-auto">
                <table class="w-full text-left border-collapse">
                    <thead
                        class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200 sticky top-0 z-10">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Employee</th>
                            <th class="px-5 py-3 font-semibold text-center">Month Total Days</th>
                            <th class="px-5 py-3 font-semibold text-center">Paid Days</th>
                            <th class="px-5 py-3 font-semibold text-center text-rose-600">LOP Days</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($lopRecords as $record)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-5 py-3">
                                    <p class="font-bold text-slate-800">{{ $record->employee->emp_name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $record->employee->emp_id }} &bull;
                                        {{ $record->employee->department->dept_name ?? 'N/A' }}</p>
                                </td>
                                <td class="px-5 py-3 text-center text-slate-600 font-medium">
                                    {{ (float) $record->total_days }}
                                </td>
                                <td class="px-5 py-3 text-center text-emerald-600 font-bold">
                                    {{ (float) $record->paid_days }}
                                </td>
                                <td class="px-5 py-3 text-center">
                                    <span
                                        class="px-3 py-1 bg-rose-50 text-rose-700 rounded-lg text-sm font-extrabold shadow-sm border border-rose-100">
                                        {{ (float) $record->lop_days }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-12 text-center text-slate-500">
                                    <i class="fa-solid fa-circle-check text-4xl text-emerald-400 mb-3"></i>
                                    <p class="text-base font-medium">No Loss of Pay deductions for this month.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
