@extends('layouts.admin')
@section('title', 'Expense Claim Summary')
@section('header_title', 'Expense & Reimbursement Report')

@section('content')
    <div class="max-w-7xl mx-auto space-y-4 pb-12">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Expense Claim Summary</h2>
                <p class="text-sm text-slate-500 mt-1">Track employee reimbursement claims, categories, and UTR payout
                    references.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($claims->isNotEmpty())
                    @include('admin.partials.export-button', ['label' => 'Export CSV'])
                @endif

                <a href="{{ route('admin.reports.index') }}"
                    class="px-3.5 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-semibold text-xs shadow-sm inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i> Back to Reports
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100">
                <p class="text-[10px] font-bold text-slate-400 uppercase">Total Claimed</p>
                <p class="text-2xl font-black text-slate-800 mt-1">₹{{ number_format($totals['claimed'], 2) }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100">
                <p class="text-[10px] font-bold text-slate-400 uppercase">Reimbursed (Paid)</p>
                <p class="text-2xl font-black text-emerald-600 mt-1">₹{{ number_format($totals['reimbursed'], 2) }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100">
                <p class="text-[10px] font-bold text-slate-400 uppercase">Pending / Unpaid</p>
                <p class="text-2xl font-black text-amber-500 mt-1">₹{{ number_format($totals['pending'], 2) }}</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto max-h-[600px] overflow-y-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200 sticky top-0">
                        <tr>
                            <th class="px-3 py-2 font-semibold">Expense Date</th>
                            <th class="px-3 py-2 font-semibold">Employee</th>
                            <th class="px-3 py-2 font-semibold">Category & Description</th>
                            <th class="px-3 py-2 font-semibold">Amount</th>
                            <th class="px-3 py-2 font-semibold text-right">Status & Ref</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($claims as $claim)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2 font-mono text-xs text-slate-600">
                                    {{ $claim->expense_date->format('d M Y') }}</td>
                                <td class="px-3 py-2">
                                    <p class="font-bold text-slate-800">{{ $claim->employee->emp_name }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $claim->employee->emp_id }}</p>
                                </td>
                                <td class="px-3 py-2">
                                    <span
                                        class="px-2 py-0.5 bg-slate-100 text-slate-700 rounded text-[10px] font-bold uppercase">{{ $claim->category }}</span>
                                    <p class="text-xs text-slate-600 mt-1">{{ $claim->description }}</p>
                                </td>
                                <td class="px-3 py-2 font-mono font-bold text-slate-800">
                                    ₹{{ number_format($claim->amount, 2) }}</td>
                                <td class="px-3 py-2 text-right">
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $claim->status === 'Reimbursed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $claim->status }}</span>
                                    @if ($claim->payment_reference)
                                        <p class="text-[10px] font-mono text-slate-400 mt-0.5">UTR:
                                            {{ $claim->payment_reference }}</p>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-slate-400">No expense claims recorded.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
