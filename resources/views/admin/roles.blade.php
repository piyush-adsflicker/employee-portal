@extends('layouts.admin')
@section('title', 'Roles & Permissions')
@section('header_title', 'Role & Sub-Admin Management')

@section('content')
    <div class="max-w-7xl mx-auto space-y-4 pb-8">
        <!-- Top Bar -->
        <div
            class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-xl font-bold text-slate-800">Administrative Accounts & RBAC</h3>
                <p class="text-sm text-slate-500 mt-0.5">Create HR, Manager, Sub-Admin or Custom roles and assign granular
                    module permissions.</p>
            </div>
            <button onclick="openRoleModal('add')"
                class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2.5 rounded-xl font-semibold transition-colors flex items-center gap-2 shadow-sm text-sm">
                <i class="fa-solid fa-user-plus"></i> Add Role Account
            </button>
        </div>

        @if ($errors->any())
            <div class="p-3 bg-red-50 text-red-600 border-l-4 border-red-500 rounded-r-xl text-sm shadow-sm">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Role Accounts Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                            <th class="px-4 py-3.5 font-semibold">User Details</th>
                            <th class="px-4 py-3.5 font-semibold">Role & Scope</th>
                            <th class="px-4 py-3.5 font-semibold">Assigned Module Permissions</th>
                            <th class="px-4 py-3.5 font-semibold text-center">Status</th>
                            <th class="px-4 py-3.5 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($admins as $adm)
                            @php
                                $displayRole =
                                    $adm->role_type === 'Custom' && $adm->custom_role_name
                                        ? $adm->custom_role_name
                                        : $adm->role_type;
                                $badgeClass = 'bg-slate-100 text-slate-700 border-slate-200';
                                if ($adm->role_type === 'HR') {
                                    $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                } elseif ($adm->role_type === 'Manager') {
                                    $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                                } elseif ($adm->role_type === 'Sub-Admin') {
                                    $badgeClass = 'bg-blue-50 text-blue-700 border-blue-200';
                                }
                            @endphp
                            <tr class="hover:bg-slate-50/50 transition-colors align-top">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold shrink-0">
                                            {{ substr($adm->name, 0, 1) }}
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-800">{{ $adm->name }}</p>
                                            <p class="text-xs text-slate-500">{{ $adm->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="px-2.5 py-1 rounded-full text-xs font-bold border {{ $badgeClass }} inline-block">
                                            {{ $displayRole }}
                                        </span>
                                        @if ($adm->isTeamScoped())
                                            <span
                                                class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 inline-flex items-center gap-1">
                                                <i class="fa-solid fa-users text-[9px]"></i> Team Only
                                            </span>
                                        @else
                                            <span
                                                class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center gap-1">
                                                <i class="fa-solid fa-globe text-[9px]"></i> Org-Wide
                                            </span>
                                        @endif
                                    </div>

                                    @if ($adm->employee)
                                        <p class="text-xs text-slate-600 mt-1.5 font-semibold">
                                            <i class="fa-solid fa-id-badge text-indigo-400 mr-1"></i>
                                            {{ $adm->employee->emp_name }}
                                            <span class="text-slate-400 font-normal">({{ $adm->employee->emp_id }})</span>
                                        </p>
                                    @endif

                                    @if ($adm->department)
                                        <p class="text-xs text-slate-500 mt-1 font-medium">
                                            <i class="fa-solid fa-building text-slate-400 mr-1"></i> Dept:
                                            {{ $adm->department->dept_name }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 max-w-md">
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse($adm->permissions ?? [] as $permKey)
                                            @if (isset($modules[$permKey]))
                                                <span
                                                    class="px-2 py-0.5 bg-slate-100 text-slate-700 border border-slate-200 rounded text-[11px] font-semibold">
                                                    {{ $modules[$permKey]['label'] }}
                                                </span>
                                            @endif
                                        @empty
                                            <span class="text-xs text-slate-400 italic">Dashboard Only (No modules
                                                assigned)</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if ($adm->id === 1)
                                        <span
                                            class="text-[10px] font-bold uppercase text-emerald-600 bg-emerald-50 px-2 py-1 rounded">Primary</span>
                                    @else
                                        <button onclick="toggleAdminStatus({{ $adm->id }}, this)"
                                            class="relative inline-flex h-5 w-10 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out {{ $adm->is_active ? 'bg-emerald-500' : 'bg-slate-300' }}">
                                            <span
                                                class="pointer-events-none relative inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200 ease-in-out {{ $adm->is_active ? 'translate-x-5' : 'translate-x-0' }}"></span>
                                        </button>
                                        <div
                                            class="text-[9px] uppercase font-bold tracking-wider mt-0.5 {{ $adm->is_active ? 'text-emerald-600' : 'text-slate-400' }}">
                                            {{ $adm->is_active ? 'Active' : 'Suspended' }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                    <button onclick='openRoleModal("edit", @json($adm))'
                                        class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-100 transition-colors inline-flex items-center justify-center"
                                        title="Edit Role & Permissions">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    @if ($adm->id !== 1 && $adm->id !== Auth::guard('admin')->id())
                                        <form action="{{ route('admin.roles.destroy', $adm->id) }}" method="POST"
                                            class="inline-block"
                                            onsubmit="return confirm('Delete this administrative account?');">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 transition-colors inline-flex items-center justify-center"
                                                title="Delete">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-slate-500">
                                    <div class="flex flex-col items-center justify-center">
                                        <i class="fa-solid fa-user-shield text-4xl text-slate-300 mb-3"></i>
                                        <p class="text-base font-medium">No HR, Manager or Sub-Admin accounts created yet.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add / Edit Role Modal -->
    <div id="roleModal"
        class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-sm overflow-y-auto w-full h-full flex items-center justify-center opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-3xl transform scale-95 transition-transform duration-300 m-4 overflow-hidden"
            id="roleModalContent">
            <div class="flex items-center justify-between px-6 py-3 border-b border-slate-100 bg-slate-50/50">
                <h3 id="roleModalTitle" class="text-lg font-bold text-slate-800">Add Role Account</h3>
                <button onclick="closeRoleModal()" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>

            <form id="roleForm" method="POST" class="p-5 space-y-5 max-h-[82vh] overflow-y-auto">
                @csrf
                <div id="roleMethodContainer"></div>

                <!-- Basic Account Info -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-slate-700 text-xs font-bold uppercase mb-1.5">Full Name *</label>
                        <input type="text" name="name" id="r_name" required placeholder="e.g. Priya Sharma"
                            class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-slate-700 text-xs font-bold uppercase mb-1.5">Login Email *</label>
                        <input type="email" name="email" id="r_email" required placeholder="priya@company.com"
                            class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-slate-700 text-xs font-bold uppercase mb-1.5">Password <span
                                id="pwdReqStar" class="text-red-500">*</span></label>
                        <div class="relative">
                            <input type="password" name="password" id="r_password" minlength="8" placeholder="Min 8 chars"
                                class="w-full pl-3.5 pr-9 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500">
                            <button type="button" onclick="toggleRolePwd()"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-indigo-600">
                                <i class="fa-solid fa-eye text-xs" id="r_pwd_icon"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Role Type & Department Scope -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-3 border-t border-slate-100">
                    <div>
                        <label class="block text-slate-700 text-xs font-bold uppercase mb-1.5">Role Type *</label>
                        <select name="role_type" id="r_role_type" onchange="handleRoleTypeChange(true)" required
                            class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-semibold focus:ring-2 focus:ring-indigo-500">
                            <option value="HR">HR</option>
                            <option value="Manager">Manager</option>
                            <option value="Sub-Admin">Sub-Admin</option>
                            <option value="Custom">Other / Custom Role</option>
                        </select>
                    </div>

                    <div id="customRoleWrapper" class="hidden">
                        <label class="block text-slate-700 text-xs font-bold uppercase mb-1.5">Custom Role Title *</label>
                        <input type="text" name="custom_role_name" id="r_custom_role" placeholder="e.g. Finance Lead"
                            class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div id="deptScopeWrapper">
                        <label class="block text-slate-700 text-xs font-bold uppercase mb-1.5">Department Scope <span
                                class="text-[10px] text-slate-400 font-normal">(Optional)</span></label>
                        <select name="department_id" id="r_department_id"
                            class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                            <option value="">All Departments (Global)</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->dept_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Employee Profile Link & Reporting Access Scope -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-3 border-t border-slate-100">
                    <div>
                        <label class="block text-slate-700 text-xs font-bold uppercase mb-1.5">
                            Linked Employee Profile <span id="empReqStar" class="text-red-500 hidden">*</span>
                        </label>
                        <select name="employee_id" id="r_employee_id" onchange="handleLinkedEmployeeChange()"
                            class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500">
                            <option value="">-- Not Linked --</option>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">Links this HR/Manager login to their employee profile.
                        </p>
                    </div>

                    <div id="accessScopeWrapper">
                        <label class="block text-slate-700 text-xs font-bold uppercase mb-1.5">Data Access Scope *</label>
                        <select name="access_scope" id="r_access_scope" onchange="syncAccessScopeRequirements()" required
                            class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-semibold focus:ring-2 focus:ring-indigo-500">
                            <option value="all">Organization-Wide (All Employees)</option>
                            <option value="team_only">Reporting Team Only (Direct Team Members)</option>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">Team-Only restricts managers to view and approve only
                            their assigned team.</p>
                    </div>
                </div>

                <!-- Granular Feature Checkboxes -->
                <div id="permissionsSection" class="pt-4 border-t border-slate-100">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <div>
                            <label class="block text-slate-800 text-sm font-bold"><i
                                    class="fa-solid fa-key text-indigo-600 mr-1"></i> Allowed Admin Panel Modules</label>
                            <p class="text-xs text-slate-500">Check the features this user is permitted to access in their
                                sidebar and routes.</p>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" onclick="setAllPermissions(true)"
                                class="px-2.5 py-1 bg-indigo-50 text-indigo-600 hover:bg-indigo-100 rounded text-xs font-bold">Select
                                All</button>
                            <button type="button" onclick="setAllPermissions(false)"
                                class="px-2.5 py-1 bg-slate-100 text-slate-600 hover:bg-slate-200 rounded text-xs font-bold">Clear
                                All</button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach ($modules as $key => $mod)
                            <label
                                class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-indigo-50/40 hover:border-indigo-200 cursor-pointer transition-all">
                                <input type="checkbox" name="permissions[]" value="{{ $key }}"
                                    class="perm-checkbox mt-1 w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                                <div>
                                    <p class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                        <i class="fa-solid {{ $mod['icon'] }} text-indigo-500"></i> {{ $mod['label'] }}
                                    </p>
                                    <p class="text-[10px] text-slate-500 leading-tight mt-0.5">{{ $mod['desc'] }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                    <button type="button" onclick="closeRoleModal()"
                        class="px-4 py-2 text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg font-semibold text-sm">Cancel</button>
                    <button type="submit" id="roleSubmitBtn"
                        class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold text-sm shadow-sm">Save
                        Account</button>
                </div>
            </form>
        </div>
    </div>

    @php
        $roleEmployeesJson = $employees
            ->map(
                fn($emp) => [
                    'id' => $emp->id,
                    'label' =>
                        $emp->emp_name . ' (' . $emp->emp_id . ') — ' . ($emp->department->dept_name ?? 'No Dept'),
                    'name' => $emp->emp_name,
                    'email' => $emp->email ?? '',
                    'dept' => $emp->department_id ?? '',
                    'reporting_manager_id' => $emp->reporting_manager_id,
                    'linked_admin_id' => $linkedEmployeeMap[$emp->id] ?? null,
                ],
            )
            ->values();
    @endphp

    <script>
        const roleModal = document.getElementById('roleModal');
        const roleModalContent = document.getElementById('roleModalContent');
        const roleForm = document.getElementById('roleForm');
        const roleMethodContainer = document.getElementById('roleMethodContainer');

        // Dynamic route templates so URL prefix changes never break modal actions
        const storeRoleUrl = "{{ route('admin.roles.store') }}";
        const updateRoleUrlTemplate = "{{ route('admin.roles.update', ['admin' => '__ID__']) }}";
        const toggleRoleUrlTemplate = "{{ route('admin.roles.toggle-status', ['admin' => '__ID__']) }}";

        const rolePresets = {
            'HR': ['departments', 'designations', 'employees', 'organization_files', 'hr_letters', 'shifts', 'holidays',
                'attendance', 'leaves', 'reports'
            ],
            'Manager': ['employees', 'attendance', 'leaves', 'travel_expenses', 'reports'],
            'Sub-Admin': ['departments', 'designations', 'employees', 'assets', 'organization_files', 'hr_letters',
                'travel_expenses', 'shifts', 'holidays', 'attendance', 'leaves', 'reports'
            ],
            'Custom': []
        };

        function openRoleModal(mode, data = null) {
            roleModal.classList.remove('hidden');
            setTimeout(() => {
                roleModal.classList.remove('opacity-0');
                roleModalContent.classList.remove('scale-95');
            }, 10);

            if (mode === 'add') {
                document.getElementById('roleModalTitle').textContent = 'Create Role Account';
                document.getElementById('roleSubmitBtn').textContent = 'Create Account';
                roleForm.action = storeRoleUrl;
                roleMethodContainer.innerHTML = '';

                document.getElementById('r_name').value = '';
                document.getElementById('r_email').value = '';
                document.getElementById('r_password').value = '';
                document.getElementById('r_password').required = true;
                document.getElementById('pwdReqStar').classList.remove('hidden');

                document.getElementById('r_role_type').value = 'HR';
                document.getElementById('r_custom_role').value = '';
                document.getElementById('r_department_id').value = '';

                populateHierarchyFields('add', null);
                handleRoleTypeChange(true);
            } else {
                document.getElementById('roleModalTitle').textContent = 'Edit Role & Permissions: ' + data.name;
                document.getElementById('roleSubmitBtn').textContent = 'Save Changes';
                roleForm.action = updateRoleUrlTemplate.replace('__ID__', data.id);
                roleMethodContainer.innerHTML = '<input type="hidden" name="_method" value="PUT">';

                document.getElementById('r_name').value = data.name;
                document.getElementById('r_email').value = data.email;
                document.getElementById('r_password').value = '';
                document.getElementById('r_password').required = false;
                document.getElementById('pwdReqStar').classList.add('hidden');

                document.getElementById('r_role_type').value = data.role_type || 'HR';
                document.getElementById('r_custom_role').value = data.custom_role_name || '';
                document.getElementById('r_department_id').value = data.department_id || '';

                populateHierarchyFields('edit', data);
                handleRoleTypeChange(false);

                const savedPerms = Array.isArray(data.permissions) ? data.permissions : [];
                document.querySelectorAll('.perm-checkbox').forEach(cb => {
                    cb.checked = savedPerms.includes(cb.value);
                });
            }
        }

        function closeRoleModal() {
            roleModal.classList.add('opacity-0');
            roleModalContent.classList.add('scale-95');
            setTimeout(() => roleModal.classList.add('hidden'), 300);
        }

        const roleEmployeesList = @json($roleEmployeesJson);
        let activeRoleAdminId = '';

        function rebuildRoleEmployeeOptions(selectedEmpId = '') {
            const empSelect = document.getElementById('r_employee_id');
            const scope = document.getElementById('r_access_scope').value;
            const keepValue = selectedEmpId !== '' ? String(selectedEmpId) : empSelect.value;

            empSelect.innerHTML = '<option value="">-- Not Linked --</option>';

            roleEmployeesList.forEach(emp => {
                const empIdStr = String(emp.id);
                const linkedAdminId = emp.linked_admin_id ? String(emp.linked_admin_id) : '';

                // Hide employees already linked to any other management account
                if (linkedAdminId && linkedAdminId !== activeRoleAdminId) {
                    return;
                }

                if (scope === 'team_only' && emp.reporting_manager_id && empIdStr !== keepValue) {
                    return;
                }

                const opt = document.createElement('option');
                opt.value = empIdStr;
                opt.textContent = emp.label;
                opt.setAttribute('data-name', emp.name);
                opt.setAttribute('data-email', emp.email);
                opt.setAttribute('data-dept', emp.dept);
                empSelect.appendChild(opt);
            });

            // Restore selected value if still eligible
            const hasKeepOption = Array.from(empSelect.options).some(opt => opt.value === keepValue);
            empSelect.value = hasKeepOption ? keepValue : '';
        }

        function populateHierarchyFields(mode, adminData = null) {
            const scopeSelect = document.getElementById('r_access_scope');
            activeRoleAdminId = (mode === 'edit' && adminData) ? String(adminData.id) : '';

            if (mode === 'edit' && adminData) {
                scopeSelect.value = adminData.access_scope || 'all';
                rebuildRoleEmployeeOptions(adminData.employee_id ? String(adminData.employee_id) : '');
            } else {
                scopeSelect.value = 'all';
                rebuildRoleEmployeeOptions('');
            }

            syncAccessScopeRequirements();
        }

        function syncAccessScopeRequirements() {
            const scopeSelect = document.getElementById('r_access_scope');
            const empSelect = document.getElementById('r_employee_id');
            const empStar = document.getElementById('empReqStar');

            rebuildRoleEmployeeOptions(empSelect.value);

            if (scopeSelect.value === 'team_only') {
                empSelect.required = true;
                empStar.classList.remove('hidden');
            } else {
                empSelect.required = false;
                empStar.classList.add('hidden');
            }
        }

        function handleRoleTypeChange(applyPreset = false) {
            const roleType = document.getElementById('r_role_type').value;
            const customWrapper = document.getElementById('customRoleWrapper');
            const customInput = document.getElementById('r_custom_role');
            const scopeSelect = document.getElementById('r_access_scope');

            if (roleType === 'Custom') {
                customWrapper.classList.remove('hidden');
                customInput.required = true;
            } else {
                customWrapper.classList.add('hidden');
                customInput.required = false;
            }

            if (applyPreset && rolePresets[roleType]) {
                const preset = rolePresets[roleType];
                document.querySelectorAll('.perm-checkbox').forEach(cb => {
                    cb.checked = preset.includes(cb.value);
                });

                scopeSelect.value = roleType === 'Manager' ? 'team_only' : 'all';
            }

            syncAccessScopeRequirements();
        }

        function setAllPermissions(state) {
            document.querySelectorAll('.perm-checkbox').forEach(cb => cb.checked = state);
        }

        function toggleRolePwd() {
            const input = document.getElementById('r_password');
            const icon = document.getElementById('r_pwd_icon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        function toggleAdminStatus(id, btn) {
            fetch(toggleRoleUrlTemplate.replace('__ID__', id), {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const knob = btn.querySelector('span');
                        const label = btn.nextElementSibling;
                        if (data.is_active) {
                            btn.classList.replace('bg-slate-300', 'bg-emerald-500');
                            knob.classList.replace('translate-x-0', 'translate-x-5');
                            label.textContent = 'Active';
                            label.classList.replace('text-slate-400', 'text-emerald-600');
                        } else {
                            btn.classList.replace('bg-emerald-500', 'bg-slate-300');
                            knob.classList.replace('translate-x-5', 'translate-x-0');
                            label.textContent = 'Suspended';
                            label.classList.replace('text-emerald-600', 'text-slate-400');
                        }
                    } else {
                        Swal.fire('Action Denied', data.message || 'Unable to change status.', 'error');
                    }
                });
        }

        function handleLinkedEmployeeChange() {
            const empSelect = document.getElementById('r_employee_id');
            const selectedOpt = empSelect.options[empSelect.selectedIndex];

            if (!selectedOpt || !selectedOpt.value) {
                return;
            }

            const empName = selectedOpt.getAttribute('data-name') || '';
            const empEmail = selectedOpt.getAttribute('data-email') || '';
            const empDept = selectedOpt.getAttribute('data-dept') || '';

            if (empName) {
                document.getElementById('r_name').value = empName;
            }
            if (empEmail) {
                document.getElementById('r_email').value = empEmail;
            }
            if (empDept) {
                document.getElementById('r_department_id').value = empDept;
            }
        }
    </script>
@endsection
