@extends('layouts.admin')
@section('title', 'Analytics & Reports')
@section('header_title', 'Analytics & Reports Hub')

@section('content')
    @php
        $admin = Auth::guard('admin')->user();
    @endphp
    <div class="max-w-7xl mx-auto space-y-6 pb-12">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Reports Dashboard</h2>
            <p class="text-sm text-slate-500 mt-1">Access standardized analytics across your permitted organizational
                modules.</p>
        </div>

        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-x-8 gap-y-12">
                <!-- Column 1: Employee Information -->
                @if ($admin->hasPermission('employees'))
                    <div>
                        <h3
                            class="text-base font-bold text-slate-800 flex items-center gap-2 mb-6 border-b border-slate-100 pb-3">
                            <i class="fa-regular fa-address-card text-indigo-600"></i> Employee Information
                        </h3>
                        <ul class="space-y-4">
                            <li>
                                <a href="{{ route('admin.reports.employees.career') }}"
                                    class="group flex items-center justify-between text-sm text-slate-600 hover:text-indigo-600 transition-colors border-b border-slate-50 pb-4">
                                    <span class="flex items-center gap-2"><i
                                            class="fa-regular fa-star text-slate-300 group-hover:text-amber-400 transition-colors"></i>
                                        Career History</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.reports.employees.distribution') }}"
                                    class="group flex items-center justify-between text-sm text-slate-600 hover:text-indigo-600 transition-colors border-b border-slate-50 pb-4">
                                    <span class="flex items-center gap-2"><i
                                            class="fa-regular fa-star text-slate-300 group-hover:text-amber-400 transition-colors"></i>
                                        Distribution (Dept/Role)</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif

                <!-- Column 2: Leave Tracker -->
                @if ($admin->hasPermission('leaves'))
                    <div>
                        <h3
                            class="text-base font-bold text-slate-800 flex items-center gap-2 mb-6 border-b border-slate-100 pb-3">
                            <i class="fa-solid fa-umbrella-beach text-teal-600"></i> Leave Tracker
                        </h3>
                        <ul class="space-y-4">
                            <li>
                                <a href="{{ route('admin.reports.leaves.daily') }}"
                                    class="group flex items-center justify-between text-sm text-slate-600 hover:text-teal-600 transition-colors border-b border-slate-50 pb-4">
                                    <span class="flex items-center gap-2"><i
                                            class="fa-regular fa-star text-slate-300 group-hover:text-amber-400 transition-colors"></i>
                                        Daily leave status</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.reports.leaves.summary') }}"
                                    class="group flex items-center justify-between text-sm text-slate-600 hover:text-teal-600 transition-colors border-b border-slate-50 pb-4">
                                    <span class="flex items-center gap-2"><i
                                            class="fa-regular fa-star text-slate-300 group-hover:text-amber-400 transition-colors"></i>
                                        Leave type wise summary</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.reports.leaves.ledger') }}"
                                    class="group flex items-center justify-between text-sm text-slate-600 hover:text-teal-600 transition-colors border-b border-slate-50 pb-4">
                                    <span class="flex items-center gap-2"><i
                                            class="fa-regular fa-star text-slate-300 group-hover:text-amber-400 transition-colors"></i>
                                        Individual leave ledger</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.reports.leaves.lop') }}"
                                    class="group flex items-center justify-between text-sm text-slate-600 hover:text-teal-600 transition-colors border-b border-slate-50 pb-4">
                                    <span class="flex items-center gap-2"><i
                                            class="fa-regular fa-star text-slate-300 group-hover:text-amber-400 transition-colors"></i>
                                        Loss of pay details</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif

                <!-- Column 3: Attendance -->
                @if ($admin->hasPermission('attendance'))
                    <div>
                        <h3
                            class="text-base font-bold text-slate-800 flex items-center gap-2 mb-6 border-b border-slate-100 pb-3">
                            <i class="fa-regular fa-calendar-check text-emerald-600"></i> Attendance
                        </h3>
                        <ul class="space-y-4">
                            <li>
                                <a href="{{ route('admin.reports.attendance.daily') }}"
                                    class="group flex items-center justify-between text-sm text-slate-600 hover:text-emerald-600 transition-colors border-b border-slate-50 pb-4">
                                    <span class="flex items-center gap-2"><i
                                            class="fa-regular fa-star text-slate-300 group-hover:text-amber-400 transition-colors"></i>
                                        Daily attendance status</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.reports.attendance.early-late') }}"
                                    class="group flex items-center justify-between text-sm text-slate-600 hover:text-emerald-600 transition-colors border-b border-slate-50 pb-4">
                                    <span class="flex items-center gap-2"><i
                                            class="fa-regular fa-star text-slate-300 group-hover:text-amber-400 transition-colors"></i>
                                        Early/late check-in and out</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.reports.attendance.presence') }}"
                                    class="group flex items-center justify-between text-sm text-slate-600 hover:text-emerald-600 transition-colors border-b border-slate-50 pb-4">
                                    <span class="flex items-center gap-2"><i
                                            class="fa-regular fa-star text-slate-300 group-hover:text-amber-400 transition-colors"></i>
                                        Presence hours break-up</span>
                                </a>
                            </li>
                            @if ($admin->hasPermission('payroll'))
                                <li>
                                    <a href="{{ route('admin.reports.attendance.payroll-data') }}"
                                        class="group flex items-center justify-between text-sm text-slate-600 hover:text-emerald-600 transition-colors border-b border-slate-50 pb-4">
                                        <span class="flex items-center gap-2"><i
                                                class="fa-regular fa-star text-slate-300 group-hover:text-amber-400 transition-colors"></i>
                                            Attendance data for payroll</span>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>
                @endif

                <!-- Column 4: Time Tracker & Financials -->
                @if ($admin->hasPermission('travel_expenses') || $admin->hasPermission('payroll') || $admin->hasPermission('attendance'))
                    <div>
                        <h3
                            class="text-base font-bold text-slate-800 flex items-center gap-2 mb-6 border-b border-slate-100 pb-3">
                            <i class="fa-solid fa-clock-rotate-left text-amber-600"></i> Time & Expense
                        </h3>
                        <ul class="space-y-4">
                            @if ($admin->hasPermission('attendance'))
                                <li>
                                    <a href="{{ route('admin.reports.attendance.presence') }}"
                                        class="group flex items-center justify-between text-sm text-slate-600 hover:text-amber-600 transition-colors border-b border-slate-50 pb-4">
                                        <span class="flex items-center gap-2"><i
                                                class="fa-regular fa-star text-slate-300 group-hover:text-amber-400 transition-colors"></i>
                                            Scheduled vs Worked & Overtime</span>
                                    </a>
                                </li>
                            @endif
                            @if ($admin->hasPermission('travel_expenses'))
                                <li>
                                    <a href="{{ route('admin.reports.finance.expenses') }}"
                                        class="group flex items-center justify-between text-sm text-slate-600 hover:text-amber-600 transition-colors border-b border-slate-50 pb-4">
                                        <span class="flex items-center gap-2"><i
                                                class="fa-regular fa-star text-slate-300 group-hover:text-amber-400 transition-colors"></i>
                                            Expense Claim Summary</span>
                                    </a>
                                </li>
                            @endif
                            @if ($admin->hasPermission('payroll'))
                                <li>
                                    <a href="{{ route('admin.reports.finance.disbursals') }}"
                                        class="group flex items-center justify-between text-sm text-slate-600 hover:text-amber-600 transition-colors border-b border-slate-50 pb-4">
                                        <span class="flex items-center gap-2"><i
                                                class="fa-regular fa-star text-slate-300 group-hover:text-amber-400 transition-colors"></i>
                                            Monthly Salary Disbursals</span>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection