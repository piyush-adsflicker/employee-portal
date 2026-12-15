@extends('layouts.admin')
@section('title', 'Salary Disbursal Report')
@section('header_title', 'Monthly Payroll Disbursal Register')

@section('content')
    <div class="max-w-7xl mx-auto space-y-4 pb-12">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Monthly Salary Disbursals</h2>
                <p class="text-sm text-slate-500 mt-1">Consolidated payroll register with bank account & IFSC details for
                    salary transfer.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($payslips->isNotEmpty())
                    @include('admin.partials.export-button', ['label' => 'Export Bank Sheet'])
                @endif

                <a href="{{ route('admin.reports.index') }}"
                    class="px-3.5 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-semibold text-xs shadow-sm inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i> Back to Reports
                </a>
            </div>
        </div>

        <div
            class="bg-white rounded-xl shadow-sm border border-slate-100 p-3 flex flex-wrap items-end justify-between gap-4">
            <form action="{{ route('admin.reports.finance.disbursals') }}" method="GET"
                class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Month</label>
                    <select name="month"
                        class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-semibold">
                        @foreach ($generatedPeriods->unique('month') as $p)
                            <option value="{{ $p->month }}" {{ $p->month == $month ? 'selected' : '' }}>
                                {{ date('F', mktime(0, 0, 0, $p->month, 1)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Year</label>
                    <select name="year"
                        class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-semibold">
                        @foreach ($generatedPeriods->unique('year') as $p)
                            <option value="{{ $p->year }}" {{ $p->year == $year ? 'selected' : '' }}>
                                {{ $p->year }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit"
                    class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold">Load
                    Register</button>
            </form>
            <div class="text-right">
                <p class="text-[10px] font-bold text-slate-400 uppercase">Total Net Disbursal</p>
                <p class="text-2xl font-black text-indigo-600">₹{{ number_format($payslips->sum('net_pay'), 2) }}</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto max-h-[600px] overflow-y-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200 sticky top-0">
                        <tr>
                            <th class="px-3 py-2 font-semibold">Employee</th>
                            <th class="px-3 py-2 font-semibold">Bank & Account Details</th>
                            <th class="px-3 py-2 font-semibold text-center">Paid / LOP</th>
                            <th class="px-3 py-2 font-semibold text-right">Gross</th>
                            <th class="px-3 py-2 font-semibold text-right">Deductions</th>
                            <th class="px-3 py-2 font-semibold text-right text-indigo-600">Net Payable</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payslips as $slip)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2">
                                    <p class="font-bold text-slate-800">{{ $slip->employee->emp_name }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $slip->employee->emp_id }} &bull;
                                        {{ $slip->employee->department->dept_name ?? 'N/A' }}</p>
                                </td>
                                <td class="px-3 py-2 text-xs">
                                    <p class="font-bold text-slate-700">{{ $slip->employee->bank_name ?: 'Bank Not Set' }}
                                    </p>
                                    <p class="font-mono text-slate-500">A/C: {{ $slip->employee->bank_account_no ?: '--' }}
                                        | IFSC: {{ $slip->employee->bank_ifsc ?: '--' }}</p>
                                </td>
                                <td class="px-3 py-2 text-center text-xs font-bold">
                                    <span class="text-emerald-600">{{ (float) $slip->paid_days }}d</span> / <span
                                        class="text-rose-500">{{ (float) $slip->lop_days }}d</span>
                                </td>
                                <td class="px-3 py-2 text-right font-mono text-emerald-600 font-bold">
                                    ₹{{ number_format($slip->gross_earnings, 2) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-rose-500 font-bold">
                                    ₹{{ number_format($slip->total_deductions, 2) }}</td>
                                <td class="px-3 py-2 text-right font-mono font-black text-indigo-600 text-base">
                                    ₹{{ number_format($slip->net_pay, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-slate-400">No payslips generated for
                                    this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
