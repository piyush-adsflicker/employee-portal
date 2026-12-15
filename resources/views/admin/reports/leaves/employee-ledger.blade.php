@extends('layouts.admin')
@section('title', 'Individual Leave Ledger')
@section('header_title', 'Individual Employee Leave Ledger')

@section('content')
    <div class="max-w-7xl mx-auto space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-2">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Individual Leave Ledger</h2>
                <p class="text-sm text-slate-500 mt-1">Trace all leave allocations, HR adjustments, and approved deductions
                    for an employee.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($selectedEmployee && $ledger->isNotEmpty())
                    @include('admin.partials.export-button', ['label' => 'Export Ledger'])
                @endif

                <a href="{{ route('admin.reports.index') }}"
                    class="px-3.5 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-semibold text-xs shadow-sm inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i> Back to Reports
                </a>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-3">
            <form action="{{ route('admin.reports.leaves.ledger') }}" method="GET" class="flex flex-wrap items-end gap-3">
                <div class="w-full max-w-sm">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Select
                        Employee</label>
                    <select name="employee_id" required
                        class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 font-semibold text-slate-700">
                        <option value="">-- Choose Employee --</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}" {{ $selectedEmpId == $emp->id ? 'selected' : '' }}>
                                {{ $emp->emp_name }} ({{ $emp->emp_id }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit"
                    class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold shadow-sm transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-magnifying-glass"></i> View Ledger
                </button>
            </form>
        </div>

        @if ($selectedEmployee)
            <!-- Employee Profile Header -->
            <div
                class="bg-white p-3 rounded-2xl shadow-sm border border-slate-100 flex flex-col md:flex-row items-center gap-3">
                <div
                    class="w-12 h-12 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-xl shrink-0 overflow-hidden border border-indigo-200">
                    @if ($selectedEmployee->profile_photo)
                        <img src="{{ asset($selectedEmployee->profile_photo) }}" class="w-full h-full object-cover">
                    @else
                        {{ substr($selectedEmployee->emp_name, 0, 1) }}
                    @endif
                </div>
                <div class="flex-1 text-center md:text-left">
                    <h3 class="text-lg font-bold text-slate-800">{{ $selectedEmployee->emp_name }}</h3>
                    <p class="text-xs text-slate-500 font-medium">{{ $selectedEmployee->emp_id }} &bull;
                        {{ $selectedEmployee->department->dept_name ?? 'N/A' }}</p>
                </div>
                <div class="flex gap-2">
                    <span
                        class="px-3 py-1 bg-slate-50 border border-slate-200 text-slate-600 rounded-lg text-xs font-bold uppercase tracking-wider">
                        {{ $selectedEmployee->employment_type }}
                    </span>
                </div>
            </div>

            <!-- Ledger Data Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="px-3 py-2 border-b border-slate-100 bg-slate-50/50">
                    <h4 class="font-bold text-slate-800 text-sm">Chronological Leave History</h4>
                </div>
                <div class="overflow-x-auto max-h-120 overflow-y-auto">
                    <table class="w-full text-left border-collapse whitespace-nowrap">
                        <thead
                            class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200 sticky top-0 z-10">
                            <tr>
                                <th class="px-4 py-2 font-semibold">Date</th>
                                <th class="px-4 py-2 font-semibold">Category</th>
                                <th class="px-4 py-2 font-semibold">Leave Type</th>
                                <th class="px-4 py-2 font-semibold text-center">Days / Impact</th>
                                <th class="px-4 py-2 font-semibold w-full">Description / Reason</th>
                                <th class="px-4 py-2 font-semibold text-right">Processed By</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm font-medium">
                            @forelse($ledger as $entry)
                                @php
                                    // Color coding based on action impact
                                    $impactColor = 'text-slate-600 bg-slate-100';
                                    $sign = '';
                                    if (in_array($entry['action'], ['Credit', 'Initial Allocation'])) {
                                        $impactColor = 'text-emerald-700 bg-emerald-50';
                                        $sign = '+';
                                    } elseif (in_array($entry['action'], ['Debit', 'Debit (Used)', 'Policy Sync'])) {
                                        $impactColor = 'text-rose-700 bg-rose-50';
                                        $sign = '-';
                                    }
                                @endphp
                                <tr class="hover:bg-slate-50/50 transition-colors align-top">
                                    <td class="px-4 py-2 text-slate-500 font-mono text-xs">
                                        {{ \Carbon\Carbon::parse($entry['date'])->format('d M Y, H:i') }}
                                    </td>
                                    <td class="px-4 py-2">
                                        <span
                                            class="px-2 py-0.5 rounded text-[10px] uppercase font-bold tracking-wider {{ $entry['type'] === 'Adjustment' ? 'bg-indigo-50 text-indigo-700' : 'bg-amber-50 text-amber-700' }}">
                                            {{ $entry['type'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2 text-slate-700">
                                        {{ $entry['leave_name'] }}
                                    </td>
                                    <td class="px-4 py-2 text-center">
                                        <span
                                            class="px-2.5 py-0.5 rounded text-xs font-bold border border-transparent {{ $impactColor }}">
                                            {{ $sign }}{{ (float) $entry['days'] }}d
                                        </span>
                                    </td>
                                    <td class="px-4 py-2 text-slate-600 text-xs font-sans max-w-md truncate"
                                        title="{{ $entry['description'] }}">
                                        @if ($entry['action'] === 'Debit (Used)')
                                            <i class="fa-solid fa-plane-departure text-slate-400 mr-1"></i>
                                        @else
                                            <i class="fa-solid fa-sliders text-slate-400 mr-1"></i>
                                        @endif
                                        {{ $entry['description'] }}
                                    </td>
                                    <td class="px-4 py-2 text-right text-slate-400 text-xs">
                                        {{ $entry['by'] }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-12 text-center text-slate-500 font-sans">
                                        <i class="fa-solid fa-clipboard-list text-4xl text-slate-300 mb-3"></i>
                                        <p class="text-base font-medium">No leave records or adjustments found for this
                                            employee.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-10 text-center">
                <i class="fa-solid fa-magnifying-glass text-4xl text-slate-300 mb-3"></i>
                <p class="text-lg font-bold text-slate-700">Select an Employee</p>
                <p class="text-sm text-slate-500 mt-1">Use the dropdown above to view an individual's leave ledger.</p>
            </div>
        @endif
    </div>
@endsection
