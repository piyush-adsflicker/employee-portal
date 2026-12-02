<!DOCTYPE html>
<html lang="en">

<head>
    @php
        $adminUser = Auth::guard('admin')->user();
        $hasOrgSection =
            $adminUser &&
            ($adminUser->hasPermission('departments') ||
                $adminUser->hasPermission('designations') ||
                $adminUser->hasPermission('employees') ||
                $adminUser->hasPermission('assets') ||
                $adminUser->hasPermission('organization_files') ||
                $adminUser->hasPermission('payroll') ||
                $adminUser->hasPermission('hr_letters') ||
                $adminUser->hasPermission('travel_expenses'));
        $hasAttendanceSection =
            $adminUser &&
            ($adminUser->hasPermission('shifts') ||
                $adminUser->hasPermission('holidays') ||
                $adminUser->hasPermission('attendance'));
        $hasLeaveSection = $adminUser && $adminUser->hasPermission('leaves');
        $hasRoleSection = $adminUser && $adminUser->hasPermission('roles');

        $roleLabel = $adminUser
            ? ($adminUser->role_type === 'Custom' && $adminUser->custom_role_name
                ? $adminUser->custom_role_name
                : $adminUser->role_type ?? 'Administrator')
            : 'Administrator';

        // Dynamic Portal Title & Icon based on Role
        $portalBrand = 'EMS Portal';
        $portalIcon = 'fa-user-clock';
        if ($adminUser) {
            if ($adminUser->role_type === 'Super Admin') {
                $portalBrand = 'EMS Admin';
                $portalIcon = 'fa-user-shield';
            } elseif ($adminUser->role_type === 'HR') {
                $portalBrand = 'EMS HR';
                $portalIcon = 'fa-users-gear';
            } elseif ($adminUser->role_type === 'Manager') {
                $portalBrand = 'EMS Manager';
                $portalIcon = 'fa-briefcase';
            } elseif ($adminUser->role_type === 'Sub-Admin') {
                $portalBrand = 'EMS Sub-Admin';
                $portalIcon = 'fa-user-tie';
            } elseif ($adminUser->role_type === 'Custom' && $adminUser->custom_role_name) {
                $portalBrand = $adminUser->custom_role_name;
                $portalIcon = 'fa-id-card-clip';
            }
        }

        $primaryAdmin =
            \App\Models\Admin::where('role_type', 'Super Admin')
                ->where(function ($q) {
                    $q->whereNotNull('company_name')->orWhereNotNull('company_logo');
                })
                ->first() ?? \App\Models\Admin::where('role_type', 'Super Admin')->first();

        $displayCompanyName = $primaryAdmin->company_name ?? $portalBrand;
        $displayCompanyLogo = $primaryAdmin->company_logo ?? null;
    @endphp
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $portalBrand) | {{ $portalBrand }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>

<body class="bg-slate-50 flex h-screen font-sans text-slate-800 overflow-hidden">
    <div id="mobileBackdrop" onclick="toggleSidebar()"
        class="fixed inset-0 bg-slate-900/50 z-30 hidden lg:hidden backdrop-blur-sm transition-opacity duration-300 opacity-0">
    </div>

    <aside id="sidebar"
        class="fixed lg:relative inset-y-0 left-0 w-64 bg-slate-900 text-slate-300 flex flex-col transition-transform duration-300 z-40 shadow-xl -translate-x-full lg:translate-x-0">

        <div class="h-16 flex items-center justify-between px-6 border-b border-slate-800 bg-slate-950/50">
            <div class="flex items-center">
                @if ($displayCompanyLogo)
                    <div
                        class="w-8 h-8 rounded flex items-center justify-center mr-3 shrink-0 overflow-hidden bg-white p-0.5">
                        <img src="{{ asset($displayCompanyLogo) }}" alt="Logo" class="w-full h-full object-contain">
                    </div>
                @else
                    <div class="w-8 h-8 bg-indigo-500 rounded flex items-center justify-center mr-3 shrink-0">
                        <i class="fa-solid {{ $portalIcon }} text-white text-sm"></i>
                    </div>
                @endif
                <h1 class="text-lg font-bold text-white tracking-wide truncate" title="{{ $displayCompanyName }}">
                    {{ $displayCompanyName }}</h1>
            </div>
            <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 hover:text-white transition-colors">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto py-6 px-4 space-y-1">
            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2 px-2">Core</div>
            <a href="{{ route('admin.dashboard') }}"
                class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 text-white' }} rounded-lg group transition-colors">
                <i class="fa-solid fa-table-cells-large text-lg w-5 text-center"></i>
                <span class="font-medium">Dashboard</span>
            </a>

            @if ($adminUser->hasPermission('roles') || $adminUser->hasPermission('audit_logs'))
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mt-6 mb-2 px-2">Access Control
                </div>

                @if ($adminUser->hasPermission('roles'))
                    <a href="{{ route('admin.roles.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.roles.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                        <i
                            class="fa-solid fa-user-shield text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                        <span class="font-medium">Roles & Sub-Admins</span>
                    </a>
                @endif

                @if ($adminUser->hasPermission('audit_logs'))
                    <a href="{{ route('admin.audit-logs.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.audit-logs.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                        <i
                            class="fa-solid fa-clipboard-list text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                        <span class="font-medium">Audit Logs</span>
                    </a>
                @endif
            @endif

            @if ($adminUser->hasPermission('reports'))
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mt-6 mb-2 px-2">Analytics
                </div>
                <a href="{{ route('admin.reports.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.reports.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                    <i
                        class="fa-solid fa-chart-pie text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                    <span class="font-medium">Reports Hub</span>
                </a>
            @endif

            @if ($hasOrgSection)
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mt-6 mb-2 px-2">Organization
                </div>

                @if ($adminUser->hasPermission('departments'))
                    <a href="{{ route('admin.departments.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.departments.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                        <i
                            class="fa-solid fa-building text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                        <span class="font-medium">Departments</span>
                    </a>
                @endif

                @if ($adminUser->hasPermission('designations'))
                    <a href="{{ route('admin.designations.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.designations.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                        <i
                            class="fa-solid fa-id-badge text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                        <span class="font-medium">Designations</span>
                    </a>
                @endif

                @if ($adminUser->hasPermission('employees'))
                    <a href="{{ route('admin.employees.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.employees.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                        <i
                            class="fa-solid fa-users text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                        <span class="font-medium">Employees</span>
                    </a>
                    <a href="{{ route('admin.teams.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.teams.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                        <i
                            class="fa-solid fa-sitemap text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                        <span class="font-medium">Teams & Reporting</span>
                    </a>
                @endif

                @if ($adminUser->hasPermission('assets'))
                    <a href="{{ route('admin.assets.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.assets.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                        <i
                            class="fa-solid fa-laptop text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                        <span class="font-medium">Assets</span>
                    </a>
                @endif

                @if ($adminUser->hasPermission('organization_files'))
                    <a href="{{ route('admin.organization.files') }}"
                        class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.organization.files*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                        <i
                            class="fa-solid fa-folder-open text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                        <span class="font-medium">Company Files</span>
                    </a>
                @endif

                @if ($adminUser->hasPermission('payroll'))
                    <a href="{{ route('admin.payroll.payslips') }}"
                        class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.payroll.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                        <i
                            class="fa-solid fa-file-invoice-dollar text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                        <span class="font-medium">Payroll & Salary</span>
                    </a>
                @endif

                @if ($adminUser->hasPermission('hr_letters'))
                    <a href="{{ route('admin.hr-letters.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.hr-letters.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                        <i
                            class="fa-solid fa-envelope-open-text text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                        <span class="font-medium">HR Letter Requests</span>
                    </a>
                @endif

                @if ($adminUser->hasPermission('travel_expenses'))
                    <a href="{{ route('admin.travel-expenses.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.travel-expenses.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                        <i
                            class="fa-solid fa-plane-circle-check text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                        <span class="font-medium">Travel & Expenses</span>
                    </a>
                @endif
            @endif

            @if ($hasAttendanceSection)
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mt-6 mb-2 px-2">Attendance
                </div>

                @if ($adminUser->hasPermission('shifts'))
                    <a href="{{ route('admin.shifts.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.shifts.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                        <i
                            class="fa-solid fa-clock text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                        <span class="font-medium">Shifts</span>
                    </a>
                @endif

                @if ($adminUser->hasPermission('holidays'))
                    <a href="{{ route('admin.holidays.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.holidays.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                        <i
                            class="fa-solid fa-calendar-days text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                        <span class="font-medium">Holidays</span>
                    </a>
                @endif

                @if ($adminUser->hasPermission('attendance'))
                    @php
                        $pendingRegQuery = \App\Models\AttendanceRegularization::where('status', 'Pending');
                        $adminUser->applyEmployeeScope($pendingRegQuery, 'employee_id');
                        $pendingRegCount = $pendingRegQuery->count();
                    @endphp

                    <a href="{{ route('admin.attendance.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.attendance.*') && !request()->routeIs('admin.attendance.regularizations.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                        <i
                            class="fa-solid fa-calendar-check text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                        <span class="font-medium">Daily Attendance</span>
                    </a>

                    <a href="{{ route('admin.attendance.regularizations.index') }}"
                        class="flex items-center justify-between gap-2 px-3 py-2.5 {{ request()->routeIs('admin.attendance.regularizations.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                        <div class="flex items-center gap-3">
                            <i
                                class="fa-solid fa-user-clock text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                            <span class="font-medium">Regularizations</span>
                        </div>
                        @if ($pendingRegCount > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white">
                                {{ $pendingRegCount }}
                            </span>
                        @endif
                    </a>

                    @if (!$adminUser->isTeamScoped())
                        <a href="{{ route('admin.office-ips.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.office-ips.*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                            <i
                                class="fa-solid fa-network-wired text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                            <span class="font-medium">Office IP Control</span>
                        </a>
                    @endif
                @endif
            @endif

            @if ($hasLeaveSection)
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mt-6 mb-2 px-2">Leave
                    Management</div>

                <a href="{{ route('admin.leaves.requests') }}"
                    class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.leaves.requests*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                    <i
                        class="fa-solid fa-inbox text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                    <span class="font-medium">Leave Requests</span>
                </a>

                <a href="{{ route('admin.leaves.manage') }}"
                    class="flex items-center gap-3 px-3 py-2.5 {{ request()->routeIs('admin.leaves.manage*') ? 'bg-indigo-600/10 text-indigo-400' : 'hover:bg-slate-800 hover:text-white' }} rounded-lg group transition-colors">
                    <i
                        class="fa-solid fa-scale-balanced text-lg w-5 text-center group-hover:text-indigo-400 transition-colors"></i>
                    <span class="font-medium">Manage Leaves</span>
                </a>
            @endif
        </div>
    </aside>

    <div class="flex-1 flex flex-col h-screen overflow-hidden w-full">

        <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-8 z-10">
            <div class="flex items-center gap-3 sm:gap-4">
                <button onclick="toggleSidebar()"
                    class="lg:hidden text-slate-500 hover:text-slate-700 focus:outline-none transition-colors">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <h2 class="text-lg sm:text-xl font-bold text-slate-800 truncate">@yield('header_title', 'Overview')</h2>
            </div>

            <div class="flex items-center gap-4 sm:gap-6">
                <button class="relative text-slate-400 hover:text-slate-600 transition-colors">
                    <i class="fa-regular fa-bell text-xl"></i>
                    <span class="absolute top-0 right-0 w-2 h-2 bg-red-500 rounded-full border border-white"></span>
                </button>

                <div class="flex items-center gap-3 pl-4 sm:pl-6 border-l border-slate-200">
                    <div class="hidden sm:flex flex-col items-end">
                        <span
                            class="text-sm font-semibold text-slate-800">{{ $adminUser->name ?? 'Portal User' }}</span>
                        <span class="text-xs text-indigo-600 font-semibold">{{ $roleLabel }}</span>
                    </div>
                    <a href="{{ route('admin.profile') }}">
                        @if ($displayCompanyLogo)
                            <img src="{{ asset($displayCompanyLogo) }}" title="{{ $displayCompanyLogo }}"
                                alt="{{ $displayCompanyName }}"
                                class="w-9 h-9 sm:w-10 sm:h-10 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center font-bold border border-indigo-200 shrink-0">
                        @else
                            <div
                                class="w-9 h-9 sm:w-10 sm:h-10 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center font-bold border border-indigo-200 shrink-0">
                                {{ substr($adminUser->name ?? 'U', 0, 1) }}
                            </div>
                        @endif
                    </a>

                    <form id="logout-form" action="{{ route('admin.logout') }}" method="POST"
                        class="ml-1 sm:ml-2">
                        @csrf
                        <button type="button" onclick="confirmLogout()"
                            class="p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-all"
                            title="Logout">
                            <i class="fa-solid fa-arrow-right-from-bracket text-lg"></i>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-3 sm:p-4 lg:p-6">
            @yield('content')
        </main>
    </div>

    @if (session('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: "{{ session('success') }}",
                confirmButtonColor: '#4f46e5',
                timer: 4000,
                timerProgressBar: true,
                customClass: {
                    popup: 'rounded-2xl'
                }
            });
        </script>
    @endif
    @if (session('error'))
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Action Failed',
                text: "{{ session('error') }}",
                confirmButtonColor: '#4f46e5',
                customClass: {
                    popup: 'rounded-2xl'
                }
            });
        </script>
    @endif

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('mobileBackdrop');

            sidebar.classList.toggle('-translate-x-full');

            if (sidebar.classList.contains('-translate-x-full')) {
                backdrop.classList.add('opacity-0');
                setTimeout(() => backdrop.classList.add('hidden'), 300);
            } else {
                backdrop.classList.remove('hidden');
                setTimeout(() => backdrop.classList.remove('opacity-0'), 10);
            }
        }

        function confirmLogout() {
            Swal.fire({
                title: 'Are you sure?',
                text: 'You will be logged out of your session.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, log out',
                cancelButtonText: 'Cancel',
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-lg px-4 py-2 text-sm font-semibold',
                    cancelButton: 'rounded-lg px-4 py-2 text-sm font-semibold'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('logout-form').submit();
                }
            });
        }
    </script>
</body>

</html>
