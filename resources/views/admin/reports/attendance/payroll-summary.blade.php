@extends('layouts.admin')
@section('title', 'Payroll Attendance Summary')
@section('header_title', 'Monthly Attendance Muster for Payroll')

@section('content')
    <div class="max-w-7xl mx-auto space-y-4 pb-12">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Attendance Data for Payroll</h2>
                <p class="text-sm text-slate-500 mt-1">Monthly muster roll showing Present, Late, Half-Day, Leaves, Weekly
                    Offs, and Payable Days.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($summary->isNotEmpty())
                    @include('admin.partials.export-button', ['label' => 'Export Muster Roll'])
                @endif

                <a href="{{ route('admin.reports.index') }}"
                    class="px-3.5 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-semibold text-xs shadow-sm inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i> Back to Reports
                </a>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-3">
            <form action="{{ route('admin.reports.attendance.payroll-data') }}" method="GET"
                class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Month</label>
                    <select name="month"
                        class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-semibold">
                        @for ($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ $m == $month ? 'selected' : '' }}>
                                {{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Year</label>
                    <select name="year"
                        class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-semibold">
                        <option value="{{ date('Y') }}" {{ $year == date('Y') ? 'selected' : '' }}>{{ date('Y') }}
                        </option>
                        <option value="{{ date('Y') - 1 }}" {{ $year == date('Y') - 1 ? 'selected' : '' }}>
                            {{ date('Y') - 1 }}</option>
                    </select>
                </div>
                <button type="submit"
                    class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold">Generate</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto max-h-[600px] overflow-y-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200 sticky top-0">
                        <tr>
                            <th class="px-4 py-2 font-semibold">Employee</th>
                            <th class="px-3 py-2 font-semibold text-center">Present</th>
                            <th class="px-3 py-2 font-semibold text-center">Late</th>
                            <th class="px-3 py-2 font-semibold text-center">Half Day</th>
                            <th class="px-3 py-2 font-semibold text-center">Leaves</th>
                            <th class="px-3 py-2 font-semibold text-center">W/O & Hol</th>
                            <th class="px-3 py-2 font-semibold text-center text-rose-600">LOP</th>
                            <th class="px-4 py-2 font-semibold text-right text-emerald-600">Payable Days</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($summary as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2">
                                    <p class="font-bold text-slate-800">{{ $row['employee']->emp_name }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $row['employee']->emp_id }} &bull;
                                        {{ $row['employee']->department->dept_name ?? 'N/A' }}</p>
                                </td>
                                <td class="px-3 py-2 text-center font-bold text-emerald-600">{{ $row['present'] }}</td>
                                <td class="px-3 py-2 text-center font-bold text-amber-600">{{ $row['late'] }}</td>
                                <td class="px-3 py-2 text-center font-bold text-orange-500">{{ $row['half_day'] }}</td>
                                <td class="px-3 py-2 text-center font-bold text-blue-600">{{ $row['leave'] }}</td>
                                <td class="px-3 py-2 text-center text-slate-500">{{ $row['week_off_hol'] }}</td>
                                <td class="px-3 py-2 text-center font-bold text-rose-600">{{ $row['lop_days'] }}</td>
                                <td class="px-4 py-2 text-right">
                                    <span
                                        class="px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-lg font-extrabold text-xs">{{ $row['payable_days'] }}
                                        / {{ $row['total_days'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
