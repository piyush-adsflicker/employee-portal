@extends('layouts.admin')
@section('title', 'Workforce Distribution')
@section('header_title', 'Workforce Distribution Report')

@section('content')
    <div class="max-w-7xl mx-auto space-y-5 pb-12">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Department & Role Distribution</h2>
                <p class="text-sm text-slate-500 mt-1">Headcount breakdown across departments, designations, and employment
                    stages.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($totalActive > 0)
                    @include('admin.partials.export-button')
                @endif

                <a href="{{ route('admin.reports.index') }}"
                    class="px-3.5 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-semibold text-xs shadow-sm inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i> Back to Reports
                </a>
            </div>
        </div>

        <!-- Lifecycle Summary Cards -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
            <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100">
                <p class="text-[10px] font-bold text-slate-400 uppercase">Total Active</p>
                <p class="text-2xl font-black text-indigo-600 mt-1">{{ $totalActive }}</p>
            </div>
            @foreach (['Full-Time', 'Probation', 'Pre-onboarding', 'Intern'] as $stage)
                <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">{{ $stage }}</p>
                    <p class="text-2xl font-black text-slate-800 mt-1">{{ $lifecycleBreakdown[$stage] ?? 0 }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <!-- By Department -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/50">
                    <h4 class="font-bold text-slate-800 text-sm">Headcount by Department</h4>
                </div>
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">Department</th>
                            <th class="px-4 py-2.5 text-center">Active</th>
                            <th class="px-4 py-2.5 text-center">Inactive</th>
                            <th class="px-4 py-2.5 text-right">Share</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($departments as $dept)
                            @php $pct = $totalActive > 0 ? round(($dept->active_count / $totalActive) * 100, 1) : 0; @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-bold text-slate-800">{{ $dept->dept_name }} <span
                                        class="text-xs text-slate-400 font-normal">({{ $dept->dept_id }})</span></td>
                                <td class="px-4 py-2.5 text-center font-bold text-emerald-600">{{ $dept->active_count }}
                                </td>
                                <td class="px-4 py-2.5 text-center text-slate-400">{{ $dept->inactive_count }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs font-bold text-indigo-600">
                                    {{ $pct }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- By Designation -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/50">
                    <h4 class="font-bold text-slate-800 text-sm">Headcount by Designation</h4>
                </div>
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">Designation</th>
                            <th class="px-4 py-2.5 text-center">Active Staff</th>
                            <th class="px-4 py-2.5 text-right">Share</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($designations as $desig)
                            @php $pct = $totalActive > 0 ? round(($desig->active_count / $totalActive) * 100, 1) : 0; @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-bold text-slate-800">{{ $desig->designation_name }}</td>
                                <td class="px-4 py-2.5 text-center font-bold text-indigo-600">{{ $desig->active_count }}
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs font-bold text-slate-600">
                                    {{ $pct }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
