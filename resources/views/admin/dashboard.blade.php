@extends('layouts.admin')
@section('title', 'Dashboard')
@section('header_title', 'Today\'s Overview')

@section('content')
    @php
        $isTeamView = $admin->isTeamScoped() || $admin->role_type === 'Manager';
    @endphp

    <!-- Greeting & Date -->
    <div class="mb-4 flex flex-col md:flex-row md:items-end justify-between gap-2">
        <div>
            <h2 class="text-2xl font-extrabold text-slate-800">
                Welcome back, <span class="text-indigo-600">{{ explode(' ', $admin->name)[0] }}</span>
            </h2>
            <p class="text-sm text-slate-500 mt-1">Here is your daily
                {{ $isTeamView ? 'team' : 'organization' }} summary for
                {{ \Carbon\Carbon::parse($today)->format('l, F jS, Y') }}</p>
        </div>
        @if ($admin->isTeamScoped())
            <span
                class="px-4 py-2 bg-amber-50 border border-amber-200 text-amber-700 font-bold rounded-xl text-sm shadow-sm inline-flex items-center gap-2">
                <i class="fa-solid fa-users"></i> Reporting Team Scope
            </span>
        @elseif ($admin->role_type === 'Manager' && $admin->department)
            <span
                class="px-4 py-2 bg-indigo-50 border border-indigo-100 text-indigo-700 font-bold rounded-xl text-sm shadow-sm inline-flex items-center gap-2">
                <i class="fa-solid fa-users"></i> {{ $admin->department->dept_name }} Team
            </span>
        @endif
    </div>

    <!-- Universal Attendance Stat Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
        <div class="bg-white py-3 px-4 rounded-2xl shadow-sm border border-slate-100 flex flex-col">
            <span
                class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">{{ $isTeamView ? 'Team Size' : 'Total Employees' }}</span>
            <div class="flex items-center gap-2">
                <div class="w-10 h-10 bg-blue-50 text-blue-600 rounded-lg flex items-center justify-center shrink-0"><i
                        class="fa-solid fa-users"></i></div>
                <h3 class="text-2xl font-bold text-slate-800">{{ $totalEmployees }}</h3>
            </div>
        </div>
        <div class="bg-white py-3 px-4 rounded-2xl shadow-sm border border-slate-100 flex flex-col">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Present Today</span>
            <div class="flex items-center gap-2">
                <div class="w-10 h-10 bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-user-check"></i>
                </div>
                <h3 class="text-2xl font-bold text-slate-800">{{ $presentToday }}</h3>
            </div>
        </div>
        <div class="bg-white py-3 px-4 rounded-2xl shadow-sm border border-slate-100 flex flex-col">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Absent Today</span>
            <div class="flex items-center gap-2">
                <div class="w-10 h-10 bg-rose-50 text-rose-600 rounded-lg flex items-center justify-center shrink-0"><i
                        class="fa-solid fa-user-xmark"></i></div>
                <h3 class="text-2xl font-bold text-slate-800">{{ $absentToday }}</h3>
            </div>
        </div>
        <div class="bg-white py-3 px-4 rounded-2xl shadow-sm border border-slate-100 flex flex-col">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">On Leave</span>
            <div class="flex items-center gap-2">
                <div class="w-10 h-10 bg-amber-50 text-amber-600 rounded-lg flex items-center justify-center shrink-0"><i
                        class="fa-solid fa-plane"></i></div>
                <h3 class="text-2xl font-bold text-slate-800">{{ $onLeaveToday }}</h3>
            </div>
        </div>
    </div>

    <!-- Main Content Area Split -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        <!-- DYNAMIC MIDDLE COLUMN (ROLE / SCOPE SPECIFIC) -->
        <div class="lg:col-span-2 space-y-4">

            @if ($isTeamView)
                <!-- REPORTING MANAGER / TEAM-SCOPED DASHBOARD -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 py-3 px-4">
                    <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-2">
                        <h3 class="text-lg font-bold text-slate-800"><i class="fa-solid fa-inbox text-amber-500 mr-2"></i>
                            Team Approvals</h3>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-6">
                        <a href="{{ route('admin.leaves.requests') }}"
                            class="p-3 border border-amber-100 bg-amber-50/50 rounded-xl hover:bg-amber-100 transition-colors group flex items-center justify-between">
                            <div>
                                <p class="text-xs text-slate-600 font-semibold uppercase tracking-wider mb-1">Leave Requests
                                </p>
                                <h4 class="font-bold text-slate-800 text-2xl group-hover:text-amber-700">
                                    {{ $roleData['pending_leaves'] }} <span
                                        class="text-sm font-medium text-slate-500">Pending</span></h4>
                            </div>
                            <div
                                class="w-10 h-10 bg-white rounded-full flex items-center justify-center text-amber-500 shadow-sm">
                                <i class="fa-solid fa-arrow-right"></i>
                            </div>
                        </a>
                        <a href="{{ route('admin.travel-expenses.index') }}"
                            class="p-3 border border-indigo-100 bg-indigo-50/50 rounded-xl hover:bg-indigo-100 transition-colors group flex items-center justify-between">
                            <div>
                                <p class="text-xs text-slate-600 font-semibold uppercase tracking-wider mb-1">Travel Plans
                                </p>
                                <h4 class="font-bold text-slate-800 text-2xl group-hover:text-indigo-700">
                                    {{ $roleData['pending_travel'] }} <span
                                        class="text-sm font-medium text-slate-500">Pending</span></h4>
                            </div>
                            <div
                                class="w-10 h-10 bg-white rounded-full flex items-center justify-center text-indigo-500 shadow-sm">
                                <i class="fa-solid fa-arrow-right"></i>
                            </div>
                        </a>
                    </div>

                    <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-3">My Team Roster</h4>
                    <div class="flex flex-wrap gap-2">
                        @forelse ($roleData['my_team'] as $teamMember)
                            <span
                                class="px-3 py-1.5 bg-slate-50 border border-slate-200 text-slate-700 rounded-lg text-xs font-medium">
                                <i class="fa-solid fa-user text-slate-400 mr-1"></i>
                                {{ explode(' ', $teamMember->emp_name)[0] }}
                            </span>
                        @empty
                            <span class="text-xs text-slate-400 italic">No team members assigned yet.</span>
                        @endforelse
                        @if ($admin->hasPermission('employees'))
                            <a href="{{ route('admin.employees.index') }}"
                                class="px-3 py-1.5 bg-white border border-slate-200 text-indigo-600 hover:bg-indigo-50 rounded-lg text-xs font-bold transition-colors">View
                                All</a>
                        @endif
                    </div>
                </div>
            @elseif($admin->role_type === 'HR')
                <!-- HR DASHBOARD -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 py-3 px-4">
                    <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-2">
                        <h3 class="text-lg font-bold text-slate-800"><i
                                class="fa-solid fa-clipboard-user text-emerald-600 mr-2"></i> HR Action Desk</h3>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <a href="{{ route('admin.leaves.requests') }}"
                            class="p-3 border border-emerald-100 bg-emerald-50/50 rounded-xl hover:bg-emerald-50 transition-colors group block">
                            <h4 class="font-bold text-slate-800 text-xl group-hover:text-emerald-700">
                                {{ $roleData['pending_leaves'] }}</h4>
                            <p class="text-xs text-slate-600 font-semibold mt-1">Pending Leaves <i
                                    class="fa-solid fa-arrow-right text-[10px] ml-1"></i></p>
                        </a>
                        <a href="{{ route('admin.hr-letters.index') }}"
                            class="p-3 border border-blue-100 bg-blue-50/50 rounded-xl hover:bg-blue-50 transition-colors group block">
                            <h4 class="font-bold text-slate-800 text-xl group-hover:text-blue-700">
                                {{ $roleData['pending_letters'] }}</h4>
                            <p class="text-xs text-slate-600 font-semibold mt-1">Letter Requests <i
                                    class="fa-solid fa-arrow-right text-[10px] ml-1"></i></p>
                        </a>
                        <div class="p-3 border border-slate-100 bg-slate-50 rounded-xl">
                            <h4 class="font-bold text-slate-800 text-xl">{{ $roleData['new_hires'] }}</h4>
                            <p class="text-xs text-slate-500 font-semibold mt-1">Hired This Month</p>
                        </div>
                    </div>
                </div>
            @else
                <!-- SUPER ADMIN / SUB-ADMIN / CUSTOM ORG-WIDE DASHBOARD -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 py-3 px-4">
                    <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-2">
                        <h3 class="text-lg font-bold text-slate-800"><i
                                class="fa-solid fa-chart-line text-indigo-600 mr-2"></i> Organization Metrics</h3>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="p-3 border border-slate-100 bg-slate-50 rounded-xl">
                            <i class="fa-solid fa-building text-2xl text-slate-400 mb-2 block"></i>
                            <h4 class="font-bold text-slate-800 text-lg">{{ $roleData['departments'] }}</h4>
                            <p class="text-xs text-slate-500 font-semibold uppercase">Departments</p>
                        </div>
                        <div class="p-3 border border-slate-100 bg-slate-50 rounded-xl">
                            <i class="fa-solid fa-wallet text-2xl text-amber-400 mb-2 block"></i>
                            <h4 class="font-bold text-slate-800 text-lg">
                                ₹{{ number_format($roleData['pending_expenses'], 2) }}</h4>
                            <p class="text-xs text-slate-500 font-semibold uppercase">Pending Expenses</p>
                        </div>
                        <div class="p-3 border border-slate-100 bg-slate-50 rounded-xl">
                            <i class="fa-solid fa-user-shield text-2xl text-indigo-400 mb-2 block"></i>
                            <h4 class="font-bold text-slate-800 text-lg">{{ $roleData['active_admins'] }}</h4>
                            <p class="text-xs text-slate-500 font-semibold uppercase">Active Mgmt Roles</p>
                        </div>
                    </div>
                </div>
            @endif

        </div>

        <!-- LIVE ACTIVITY WIDGET (RIGHT COLUMN) -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 py-3 px-4 h-fit">
            <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-2">
                <h3 class="text-lg font-bold text-slate-800">Live Check-ins</h3>
                @if ($admin->hasPermission('attendance'))
                    <a href="{{ route('admin.attendance.index') }}"
                        class="text-xs font-bold text-indigo-600 hover:text-indigo-800">View Grid</a>
                @endif
            </div>

            @if ($recentCheckins->isEmpty())
                <div class="text-center py-5">
                    <i class="fa-regular fa-clock text-3xl text-slate-300 mb-2"></i>
                    <p class="text-sm text-slate-500">No check-ins logged yet today.</p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($recentCheckins as $checkin)
                        <div class="flex items-center gap-2">
                            <div
                                class="w-10 h-10 bg-slate-100 rounded-full flex items-center justify-center text-slate-600 font-bold text-xs shrink-0 overflow-hidden">
                                @if ($checkin->employee->profile_photo)
                                    <img src="{{ asset($checkin->employee->profile_photo) }}"
                                        class="w-full h-full object-cover">
                                @else
                                    {{ substr($checkin->employee->emp_name, 0, 1) }}
                                @endif
                            </div>
                            <div class="flex-1 overflow-hidden">
                                <h4 class="text-sm font-semibold text-slate-800 truncate">
                                    {{ $checkin->employee->emp_name }}</h4>
                                <p class="text-[10px] text-slate-500 truncate">
                                    {{ $checkin->employee->designation->designation_name ?? 'Staff' }}</p>
                            </div>
                            <span
                                class="text-xs font-bold bg-emerald-50 text-emerald-600 border border-emerald-100 px-2 py-1 rounded shrink-0">
                                {{ $checkin->check_in_time->format('h:i A') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
@endsection