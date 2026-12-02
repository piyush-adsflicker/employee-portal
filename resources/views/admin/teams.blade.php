@extends('layouts.admin')
@section('title', 'Teams & Reporting')
@section('header_title', 'Teams & Reporting Hierarchy')

@section('content')
    <div class="max-w-7xl mx-auto space-y-5 pb-12">

        <div
            class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-sitemap text-indigo-600"></i>
                    {{ $admin->isTeamScoped() ? 'My Reporting Team' : 'Organization Teams & Reporting Structure' }}
                </h2>
                <p class="text-sm text-slate-500 mt-0.5">
                    Single-level reporting view linking each Reporting Manager directly to their assigned team members.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="relative">
                    <i
                        class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" id="teamSearchInput" oninput="filterTeamCards()"
                        placeholder="Search manager or member..."
                        class="pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-indigo-500 w-56">
                </div>

                @if (!$admin->isTeamScoped())
                    <select id="teamDeptFilter" onchange="filterTeamCards()"
                        class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:ring-2 focus:ring-indigo-500">
                        <option value="">All Departments</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->dept_name }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
        </div>

        <!-- Summary Counters -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-3">
                <div
                    class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-user-tie"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Reporting Managers</p>
                    <p class="text-2xl font-extrabold text-slate-800">{{ $stats['managers'] }}</p>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-3">
                <div
                    class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Assigned Team Members</p>
                    <p class="text-2xl font-extrabold text-slate-800">{{ $stats['mapped'] }}</p>
                </div>
            </div>

            @if (!$admin->isTeamScoped())
                <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-3">
                    <div
                        class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg shrink-0">
                        <i class="fa-solid fa-user-clock"></i>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Independent / Unassigned
                        </p>
                        <p class="text-2xl font-extrabold text-slate-800">{{ $stats['unassigned'] }}</p>
                    </div>
                </div>
            @endif
        </div>

        <!-- Reporting Manager Team Cards -->
        <div class="space-y-4" id="managersGrid">
            @forelse ($managers as $manager)
                @php
                    $memberNames = $manager->teamMembers->map(fn($m) => $m->emp_name . ' ' . $m->emp_id)->implode(' ');
                    $searchBlob = strtolower($manager->emp_name . ' ' . $manager->emp_id . ' ' . $memberNames);
                    $memberDeptIds = $manager->teamMembers
                        ->pluck('department_id')
                        ->push($manager->department_id)
                        ->filter()
                        ->unique()
                        ->implode(',');
                @endphp

                <div class="team-card bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden"
                    data-search="{{ $searchBlob }}" data-depts="{{ $memberDeptIds }}">

                    <div
                        class="p-4 bg-slate-50/70 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3.5">
                            <div
                                class="w-12 h-12 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center font-extrabold text-lg shrink-0 overflow-hidden border-2 border-white shadow-sm">
                                @if ($manager->profile_photo)
                                    <img src="{{ asset($manager->profile_photo) }}" class="w-full h-full object-cover">
                                @else
                                    {{ strtoupper(substr($manager->emp_name, 0, 1)) }}
                                @endif
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-extrabold text-slate-800">{{ $manager->emp_name }}</h3>
                                    <span
                                        class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                        {{ $manager->emp_id }}
                                    </span>
                                    @if ($manager->adminAccount)
                                        <span
                                            class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $manager->adminAccount->isTeamScoped() ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                            {{ $manager->adminAccount->role_type }}
                                            ({{ $manager->adminAccount->isTeamScoped() ? 'Team Only' : 'Org-Wide' }})
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    {{ $manager->designation->designation_name ?? 'Manager' }}
                                    &bull; {{ $manager->department->dept_name ?? 'No Department' }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <span
                                class="px-3 py-1 rounded-full text-xs font-bold bg-white border border-slate-200 text-slate-700">
                                <i class="fa-solid fa-users text-indigo-500 mr-1"></i>
                                {{ $manager->teamMembers->count() }}
                                {{ Str::plural('Member', $manager->teamMembers->count()) }}
                            </span>
                            @if (!$admin->isTeamScoped())
                                <button type="button"
                                    onclick='openManageTeamModal({{ $manager->id }}, @json($manager->emp_name), @json($manager->teamMembers->pluck('id')))'
                                    class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition-colors inline-flex items-center gap-1.5 shadow-sm">
                                    <i class="fa-solid fa-user-plus"></i> Manage Team
                                </button>
                                <a href="{{ route('admin.employees.show', $manager->id) }}"
                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-indigo-50 text-indigo-600 border border-slate-200 text-xs font-bold transition-colors">
                                    View Profile
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="p-4">
                        @if ($manager->teamMembers->isNotEmpty())
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                @foreach ($manager->teamMembers as $member)
                                    <div
                                        class="p-3 rounded-xl bg-slate-50/70 border border-slate-200 hover:border-indigo-200 transition-all flex items-center justify-between gap-2.5">
                                        <a href="{{ route('admin.employees.show', $member->id) }}"
                                            class="flex items-center gap-3 overflow-hidden flex-1">
                                            <div
                                                class="w-9 h-9 rounded-full bg-teal-100 text-teal-700 flex items-center justify-center font-bold text-xs shrink-0 overflow-hidden">
                                                @if ($member->profile_photo)
                                                    <img src="{{ asset($member->profile_photo) }}"
                                                        class="w-full h-full object-cover">
                                                @else
                                                    {{ strtoupper(substr($member->emp_name, 0, 1)) }}
                                                @endif
                                            </div>
                                            <div class="overflow-hidden">
                                                <p class="text-xs font-bold text-slate-800 truncate hover:text-indigo-600">
                                                    {{ $member->emp_name }}</p>
                                                <p class="text-[11px] text-slate-500 truncate">
                                                    {{ $member->designation->designation_name ?? 'Staff' }} &bull;
                                                    {{ $member->emp_id }}
                                                </p>
                                                <p class="text-[10px] text-slate-400 truncate">
                                                    {{ $member->department->dept_name ?? 'No Dept' }}</p>
                                            </div>
                                        </a>

                                        <div class="flex items-center gap-1 shrink-0">
                                            <a href="{{ route('admin.employees.attendance', $member->id) }}"
                                                class="w-7 h-7 rounded-lg bg-teal-50 text-teal-600 hover:bg-teal-100 inline-flex items-center justify-center text-xs"
                                                title="Attendance Calendar">
                                                <i class="fa-solid fa-calendar-days"></i>
                                            </a>

                                            @if (!$admin->isTeamScoped())
                                                <button type="button"
                                                    onclick='openAssignModal({{ $member->id }}, @json($member->emp_name), {{ $manager->id }})'
                                                    class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-100 inline-flex items-center justify-center text-xs"
                                                    title="Reassign or Remove from Team">
                                                    <i class="fa-solid fa-right-left"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-5 text-xs text-slate-400 italic">
                                No direct team members assigned under {{ $manager->emp_name }} yet.
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-12 text-center text-slate-500">
                    <i class="fa-solid fa-sitemap text-4xl text-slate-300 mb-3"></i>
                    <p class="font-semibold text-base">No Reporting Teams Configured Yet</p>
                    <p class="text-xs text-slate-400 mt-1">
                        Assign a Reporting Manager to employees below or from the Employee Edit page to build teams.
                    </p>
                </div>
            @endforelse
        </div>

        <!-- Unassigned / Independent Employees Section (Org-Wide Admins Only) -->
        @if (!$admin->isTeamScoped() && $unassignedEmployees->isNotEmpty())
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden" id="unassignedSection">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                            <i class="fa-solid fa-user-clock text-amber-500"></i>
                            Independent / Unassigned Employees ({{ $unassignedEmployees->count() }})
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Employees not currently assigned under any Reporting Manager. Click Assign to map them to a
                            team.
                        </p>
                    </div>
                </div>

                <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($unassignedEmployees as $emp)
                        <div class="unassigned-card p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2.5"
                            data-search="{{ strtolower($emp->emp_name . ' ' . $emp->emp_id) }}"
                            data-dept="{{ $emp->department_id }}">
                            <a href="{{ route('admin.employees.show', $emp->id) }}"
                                class="flex items-center gap-3 overflow-hidden flex-1">
                                <div
                                    class="w-9 h-9 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-xs shrink-0 overflow-hidden">
                                    @if ($emp->profile_photo)
                                        <img src="{{ asset($emp->profile_photo) }}" class="w-full h-full object-cover">
                                    @else
                                        {{ strtoupper(substr($emp->emp_name, 0, 1)) }}
                                    @endif
                                </div>
                                <div class="overflow-hidden">
                                    <p class="text-xs font-bold text-slate-800 truncate">{{ $emp->emp_name }}</p>
                                    <p class="text-[11px] text-slate-500 truncate">
                                        {{ $emp->designation->designation_name ?? 'Staff' }} &bull; {{ $emp->emp_id }}
                                    </p>
                                </div>
                            </a>

                            <button type="button"
                                onclick='openAssignModal({{ $emp->id }}, @json($emp->emp_name), "")'
                                class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold shrink-0 transition-colors">
                                Assign
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- Quick Assign / Reassign Manager Modal (Org-Wide Admins Only) -->
    @if (!$admin->isTeamScoped())
        <div id="assignManagerModal"
            class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-sm overflow-y-auto w-full h-full flex items-center justify-center opacity-0 transition-opacity duration-300">
            <div id="assignManagerContent"
                class="bg-white rounded-2xl shadow-xl w-full max-w-md transform scale-95 transition-transform duration-300 m-4 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50/50">
                    <h3 class="text-base font-bold text-slate-800">
                        Reporting Manager: <span id="assignEmpName" class="text-indigo-600"></span>
                    </h3>
                    <button type="button" onclick="closeAssignModal()" class="text-slate-400 hover:text-slate-600">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <form id="assignManagerForm" method="POST" class="p-5 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase mb-1.5">Select Reporting
                            Manager</label>
                        <select name="reporting_manager_id" id="modal_manager_id"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500">
                            <option value="">-- Remove Reporting Manager (Independent) --</option>
                            @foreach ($eligibleManagers as $mgr)
                                <option value="{{ $mgr->id }}">
                                    {{ $mgr->emp_name }} ({{ $mgr->emp_id }}) —
                                    {{ $mgr->designation->designation_name ?? 'Staff' }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1.5">
                            Single-level hierarchy: Only top-level employees without a manager are eligible.
                        </p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" onclick="closeAssignModal()"
                            class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg font-semibold text-sm">
                            Cancel
                        </button>
                        <button type="submit"
                            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold text-sm shadow-sm">
                            Save Mapping
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bulk Manage Team Members Modal -->
        <div id="manageTeamModal"
            class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-sm overflow-y-auto w-full h-full flex items-center justify-center opacity-0 transition-opacity duration-300">
            <div id="manageTeamContent"
                class="bg-white rounded-2xl shadow-xl w-full max-w-2xl transform scale-95 transition-transform duration-300 m-4 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50/50">
                    <h3 class="text-base font-bold text-slate-800">
                        Manage Team: <span id="manageTeamManagerName" class="text-indigo-600"></span>
                    </h3>
                    <button type="button" onclick="closeManageTeamModal()" class="text-slate-400 hover:text-slate-600">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <form id="manageTeamForm" method="POST" class="p-5 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <input type="text" id="manageTeamSearch" oninput="filterManageTeamRows()"
                            placeholder="Search employee name or ID..."
                            class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs w-64 focus:bg-white focus:ring-2 focus:ring-indigo-500">
                        <div class="flex gap-2">
                            <button type="button" onclick="toggleVisibleTeamMembers(true)"
                                class="px-2.5 py-1 bg-indigo-50 text-indigo-600 hover:bg-indigo-100 rounded text-xs font-bold">
                                Select Visible
                            </button>
                            <button type="button" onclick="toggleVisibleTeamMembers(false)"
                                class="px-2.5 py-1 bg-slate-100 text-slate-600 hover:bg-slate-200 rounded text-xs font-bold">
                                Clear Visible
                            </button>
                        </div>
                    </div>

                    <div
                        class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-72 overflow-y-auto p-2.5 bg-slate-50 rounded-xl border border-slate-200">
                        @forelse ($assignableEmployees as $emp)
                            <label
                                class="team-member-row flex items-start gap-2.5 p-2.5 bg-white rounded-lg border border-slate-200 hover:border-indigo-300 cursor-pointer transition-all"
                                data-emp-id="{{ $emp->id }}"
                                data-search="{{ strtolower($emp->emp_name . ' ' . $emp->emp_id) }}">
                                <input type="checkbox" name="member_ids[]" value="{{ $emp->id }}"
                                    class="team-member-checkbox mt-0.5 w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                                <div class="overflow-hidden">
                                    <p class="text-xs font-bold text-slate-800 truncate">{{ $emp->emp_name }}</p>
                                    <p class="text-[10px] text-slate-400 truncate">
                                        {{ $emp->emp_id }} &bull; {{ $emp->department->dept_name ?? 'No Dept' }}
                                    </p>
                                    @if ($emp->reportingManager)
                                        <p class="text-[10px] text-amber-600 font-semibold truncate mt-0.5">
                                            Currently under: {{ $emp->reportingManager->emp_name }}
                                        </p>
                                    @endif
                                </div>
                            </label>
                        @empty
                            <p class="col-span-2 text-xs text-slate-400 text-center py-6">
                                No eligible employees available to assign.
                            </p>
                        @endforelse
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" onclick="closeManageTeamModal()"
                            class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg font-semibold text-sm">
                            Cancel
                        </button>
                        <button type="submit"
                            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold text-sm shadow-sm">
                            Save Team Members
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

   @php
        $eligibleManagersJson = $eligibleManagers->map(fn($mgr) => [
            'id' => $mgr->id,
            'label' => $mgr->emp_name . ' (' . $mgr->emp_id . ') — ' . ($mgr->designation->designation_name ?? 'Staff'),
        ])->values();
    @endphp

    <script>
        const assignManagerUrlTemplate = "{{ route('admin.teams.assign-manager', '__ID__') }}";
        const syncTeamMembersUrlTemplate = "{{ route('admin.teams.sync-members', '__ID__') }}";
        const eligibleManagersList = @json($eligibleManagersJson);

        function filterTeamCards() {
            const q = (document.getElementById('teamSearchInput')?.value || '').toLowerCase().trim();
            const dept = document.getElementById('teamDeptFilter')?.value || '';

            document.querySelectorAll('.team-card').forEach(card => {
                const matchText = !q || card.getAttribute('data-search').includes(q);
                const depts = (card.getAttribute('data-depts') || '').split(',');
                const matchDept = !dept || depts.includes(dept);
                card.style.display = (matchText && matchDept) ? 'block' : 'none';
            });

            document.querySelectorAll('.unassigned-card').forEach(card => {
                const matchText = !q || card.getAttribute('data-search').includes(q);
                const matchDept = !dept || card.getAttribute('data-dept') === dept;
                card.style.display = (matchText && matchDept) ? 'flex' : 'none';
            });
        }

        function openAssignModal(empId, empName, currentManagerId) {
            const modal = document.getElementById('assignManagerModal');
            const content = document.getElementById('assignManagerContent');
            const form = document.getElementById('assignManagerForm');
            const select = document.getElementById('modal_manager_id');

            document.getElementById('assignEmpName').textContent = empName;
            form.action = assignManagerUrlTemplate.replace('__ID__', empId);

            // Rebuild options dynamically and completely exclude the employee themselves
            select.innerHTML = '<option value="">-- Remove Reporting Manager (Independent) --</option>';
            eligibleManagersList.forEach(mgr => {
                if (String(mgr.id) === String(empId)) {
                    return;
                }
                const opt = document.createElement('option');
                opt.value = String(mgr.id);
                opt.textContent = mgr.label;
                select.appendChild(opt);
            });

            select.value = currentManagerId ? String(currentManagerId) : '';

            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                content.classList.remove('scale-95');
            }, 10);
        }

        function closeAssignModal() {
            const modal = document.getElementById('assignManagerModal');
            const content = document.getElementById('assignManagerContent');
            if (!modal) return;
            modal.classList.add('opacity-0');
            content.classList.add('scale-95');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }

        let activeManageManagerId = null;

        function openManageTeamModal(managerId, managerName, currentMemberIds = []) {
            const modal = document.getElementById('manageTeamModal');
            const content = document.getElementById('manageTeamContent');
            const form = document.getElementById('manageTeamForm');

            activeManageManagerId = String(managerId);
            document.getElementById('manageTeamManagerName').textContent = managerName;
            form.action = syncTeamMembersUrlTemplate.replace('__ID__', managerId);
            document.getElementById('manageTeamSearch').value = '';

            const selectedSet = currentMemberIds.map(id => String(id));

            document.querySelectorAll('.team-member-row').forEach(row => {
                const rowEmpId = row.getAttribute('data-emp-id');
                const cb = row.querySelector('.team-member-checkbox');

                // Hide the manager themselves from their own team member list
                if (rowEmpId === activeManageManagerId) {
                    row.style.display = 'none';
                    cb.checked = false;
                } else {
                    row.style.display = 'flex';
                    cb.checked = selectedSet.includes(rowEmpId);
                }
            });

            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                content.classList.remove('scale-95');
            }, 10);
        }

        function closeManageTeamModal() {
            const modal = document.getElementById('manageTeamModal');
            const content = document.getElementById('manageTeamContent');
            if (!modal) return;
            modal.classList.add('opacity-0');
            content.classList.add('scale-95');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }

        function filterManageTeamRows() {
            const q = (document.getElementById('manageTeamSearch')?.value || '').toLowerCase().trim();

            document.querySelectorAll('.team-member-row').forEach(row => {
                const rowEmpId = row.getAttribute('data-emp-id');
                if (rowEmpId === activeManageManagerId) {
                    row.style.display = 'none';
                    return;
                }
                const matchText = !q || row.getAttribute('data-search').includes(q);
                row.style.display = matchText ? 'flex' : 'none';
            });
        }

        function toggleVisibleTeamMembers(state) {
            document.querySelectorAll('.team-member-row').forEach(row => {
                if (row.style.display !== 'none') {
                    const cb = row.querySelector('.team-member-checkbox');
                    if (cb) cb.checked = state;
                }
            });
        }
    </script>
@endsection
