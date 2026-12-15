@extends('layouts.admin')
@section('title', 'Leave Type Summary')
@section('header_title', 'Leave Type Wise Summary')

@section('content')
    <div class="max-w-7xl mx-auto space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-2">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Leave Type Summary</h2>
                <p class="text-sm text-slate-500 mt-1">Review remaining leave balances across the organization by policy
                    type.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($selectedTypeId && $employees->isNotEmpty())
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
            <form action="{{ route('admin.reports.leaves.summary') }}" method="GET" class="flex flex-wrap items-end gap-3">
                <div class="w-full max-w-sm">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Select Leave
                        Policy</label>
                    <select name="leave_type_id" required
                        class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 font-semibold text-slate-700">
                        @foreach ($leaveTypes as $type)
                            <option value="{{ $type->id }}" {{ $selectedTypeId == $type->id ? 'selected' : '' }}>
                                {{ $type->name }} (Annual Quota: {{ $type->default_days }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit"
                    class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold shadow-sm transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-filter"></i> View Report
                </button>
            </form>
        </div>

        <!-- Data Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden mt-4">
            <div class="px-3 py-2 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                <h4 class="font-bold text-slate-800 text-sm">Employee Balances</h4>
                <span
                    class="text-xs text-slate-500 font-semibold border border-slate-200 bg-white px-3 py-1 rounded-full">{{ $employees->count() }}
                    Employees Listed</span>
            </div>
            <div class="overflow-x-auto max-h-120 overflow-y-auto">
                <table class="w-full text-left border-collapse">
                    <thead
                        class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200 sticky top-0 z-10">
                        <tr>
                            <th class="px-4 py-2 font-semibold">Employee</th>
                            <th class="px-4 py-2 font-semibold">Department</th>
                            <th class="px-4 py-2 font-semibold">Lifecycle Status</th>
                            <th class="px-4 py-2 font-semibold text-right">Remaining Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($employees as $emp)
                            @php
                                $balRecord = $emp->leaveBalances->first();
                            @endphp
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-4 py-2">
                                    <p class="font-bold text-slate-800">{{ $emp->emp_name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $emp->emp_id }}</p>
                                </td>
                                <td class="px-4 py-2 text-slate-600 font-medium">
                                    {{ $emp->department->dept_name ?? 'N/A' }}
                                </td>
                                <td class="px-4 py-2">
                                    <span
                                        class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $emp->employment_type === 'Full-Time' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ $emp->employment_type }}
                                    </span>
                                </td>
                                <td class="px-4 py-2 text-right">
                                    @if ($balRecord)
                                        <span
                                            class="px-3 py-1 bg-indigo-50 text-indigo-700 rounded-lg text-sm font-extrabold shadow-sm border border-indigo-100">
                                            {{ (float) $balRecord->balance }}
                                        </span>
                                    @else
                                        <span class="text-slate-300 text-xs font-semibold">Not Allocated</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-12 text-center text-slate-500">
                                    <i class="fa-solid fa-users-slash text-4xl text-slate-300 mb-3"></i>
                                    <p class="text-base font-medium">No active employees found for this report.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
