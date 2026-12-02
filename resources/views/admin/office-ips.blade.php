@extends('layouts.admin')
@section('title', 'Office IP Control')
@section('header_title', 'Strict Office IP Attendance Control')

@section('content')
    <div class="max-w-7xl mx-auto space-y-4">
        <!-- Top Header & Actions -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Office IP Whitelist & Access Control</h2>
                <p class="text-sm text-slate-500 mt-1">Assign one or multiple Office IPs to specific employees for strict
                    Check-In & Check-Out verification.</p>
            </div>
            <div>
                <button onclick="openIpModal('add')"
                    class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2.5 rounded-xl font-bold text-sm transition-colors flex items-center gap-2 shadow-sm">
                    <i class="fa-solid fa-plus"></i> Add Office IP
                </button>
            </div>
        </div>

        @if ($errors->any())
            <div class="p-2 bg-red-50 text-red-600 border-l-4 border-red-500 rounded-r-xl text-xs">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- View Switcher Tabs -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-1.5 flex flex-wrap gap-2 w-fit">
            <button onclick="switchIpTab('ips')" id="tab-ips"
                class="ip-tab px-4 py-2 rounded-lg text-sm font-bold bg-indigo-600 text-white shadow-sm transition-all flex items-center gap-2">
                <i class="fa-solid fa-network-wired"></i> Configured Office IPs ({{ $officeIps->count() }})
            </button>
            <button onclick="switchIpTab('employees')" id="tab-employees"
                class="ip-tab px-4 py-2 rounded-lg text-sm font-bold text-slate-600 hover:bg-slate-50 transition-all flex items-center gap-2">
                <i class="fa-solid fa-user-lock"></i> Employee IP Access Overview ({{ $employees->count() }})
            </button>
        </div>

        <!-- TAB 1: CONFIGURED OFFICE IPs -->
        <div id="content-ips" class="ip-content bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                            <th class="px-4 py-2.5 font-semibold">Office / Network Name</th>
                            <th class="px-4 py-2.5 font-semibold">IP Address</th>
                            <th class="px-4 py-2.5 font-semibold">Assigned Employees</th>
                            <th class="px-4 py-2.5 font-semibold text-center">Status</th>
                            <th class="px-4 py-2.5 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($officeIps as $ip)
                            <tr class="hover:bg-slate-50/50 transition-colors align-top">
                                <td class="px-4 py-3">
                                    <p class="font-bold text-slate-800">{{ $ip->office_name }}</p>
                                    @if ($ip->notes)
                                        <p class="text-xs text-slate-400 mt-0.5">{{ $ip->notes }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="px-3 py-1 bg-indigo-50 text-indigo-700 border border-indigo-100 rounded-lg font-mono font-bold text-xs">
                                        {{ $ip->ip_address }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 max-w-md">
                                    @if ($ip->employees->isNotEmpty())
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($ip->employees as $emp)
                                                <span
                                                    class="px-2 py-0.5 bg-slate-100 text-slate-700 border border-slate-200 rounded text-xs font-semibold">
                                                    {{ $emp->emp_name }} <span
                                                        class="text-[10px] text-slate-400">({{ $emp->emp_id }})</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400 italic">No employees assigned</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <button onclick="toggleIpStatus({{ $ip->id }}, this)"
                                        class="relative inline-flex h-4 w-8 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out {{ $ip->is_active ? 'bg-emerald-500' : 'bg-slate-300' }}">
                                        <span
                                            class="pointer-events-none relative inline-block h-3 w-3 transform rounded-full bg-white shadow transition duration-200 ease-in-out {{ $ip->is_active ? 'translate-x-4' : 'translate-x-0' }}"></span>
                                    </button>
                                    <div
                                        class="text-[9px] uppercase font-bold tracking-wider status-text {{ $ip->is_active ? 'text-emerald-600' : 'text-slate-400' }}">
                                        {{ $ip->is_active ? 'Active' : 'Disabled' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                    <button
                                        onclick='openIpModal("edit", @json($ip), @json($ip->employees->pluck('id')))'
                                        class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-100 transition-colors inline-flex items-center justify-center"
                                        title="Edit IP & Employees">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <form action="{{ route('admin.office-ips.destroy', $ip->id) }}" method="POST"
                                        class="inline-block" onsubmit="return confirm('Delete this Office IP?');">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                            class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 transition-colors inline-flex items-center justify-center"
                                            title="Delete">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-slate-500">
                                    <i class="fa-solid fa-network-wired text-3xl text-slate-300 mb-3"></i>
                                    <p class="font-medium">No Office IPs configured yet.</p>
                                    <p class="text-xs text-slate-400 mt-1">Click "Add Office IP" to restrict specific
                                        employees to office networks.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: EMPLOYEE IP ACCESS MATRIX -->
        <div id="content-employees"
            class="ip-content hidden bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="px-4 py-2.5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                <h4 class="font-bold text-slate-800 text-sm">Employee Check-In / Check-Out Access Mode</h4>
                <span class="text-xs text-slate-500">Employees with no active IPs assigned can check in from
                    anywhere.</span>
            </div>
            <div class="overflow-x-auto max-h-120 overflow-y-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200 sticky top-0">
                        <tr>
                            <th class="px-4 py-2.5 font-semibold">Employee</th>
                            <th class="px-4 py-2.5 font-semibold">Department</th>
                            <th class="px-4 py-2.5 font-semibold">Restriction Mode</th>
                            <th class="px-4 py-2.5 font-semibold">Allowed Office IPs</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($employees as $emp)
                            @php
                                $activeIps = $emp->officeIps->where('is_active', true);
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5">
                                    <p class="font-bold text-slate-800">{{ $emp->emp_name }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $emp->emp_id }}</p>
                                </td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $emp->department->dept_name ?? 'N/A' }}</td>
                                <td class="px-4 py-2.5">
                                    @if ($activeIps->isNotEmpty())
                                        <span
                                            class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-full text-[11px] font-bold inline-flex items-center gap-1">
                                            <i class="fa-solid fa-lock text-[10px]"></i> Strict Office IP Only
                                        </span>
                                    @else
                                        <span
                                            class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full text-[11px] font-bold inline-flex items-center gap-1">
                                            <i class="fa-solid fa-globe text-[10px]"></i> Unrestricted (Anywhere)
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5">
                                    @if ($activeIps->isNotEmpty())
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($activeIps as $allowedIp)
                                                <span
                                                    class="px-2.5 py-0.5 bg-indigo-50 text-indigo-700 border border-indigo-100 rounded font-mono text-xs font-bold">
                                                    {{ $allowedIp->office_name }}: {{ $allowedIp->ip_address }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400">All Networks Allowed</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ADD / EDIT OFFICE IP MODAL -->
    <div id="ipModal"
        class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm overflow-y-auto w-full h-full flex items-start justify-center p-3 sm:py-8 opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl transform scale-95 transition-transform duration-300 my-auto overflow-hidden"
            id="ipModalContent">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50">
                <h3 id="ipModalTitle" class="text-lg font-bold text-slate-800">Add Office IP</h3>
                <button onclick="closeIpModal()" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>

            <form id="ipForm" method="POST" action="{{ route('admin.office-ips.store') }}" class="p-4 space-y-3">
                @csrf
                <div id="ipMethodContainer"></div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Office / Branch Name *</label>
                        <input type="text" name="office_name" id="f_office_name" required
                            placeholder="e.g. Noida Branch"
                            class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-bold text-slate-600 uppercase">IP Address (IPv4 / IPv6)
                                    *</label>
                                <!-- Updated Button -->
                                <button type="button" onclick="fetchAdminPublicIp()" id="fetchIpBtn"
                                    class="text-[11px] font-bold text-indigo-600 hover:underline">
                                    Fetch My Network IP
                                </button>
                            </div>
                            <input type="text" name="ip_address" id="f_ip_address" required
                                placeholder="e.g. 122.160.xx.xx"
                                class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-mono font-bold focus:bg-white focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Notes (Optional)</label>
                    <input type="text" name="notes" id="f_notes" placeholder="e.g. 2nd Floor Router static IP"
                        class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- Employee Selection List with Search & Department Filter -->
                <div class="pt-3 border-t border-slate-100">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <div>
                            <label class="block text-sm font-bold text-slate-800">Select Employees Bound to This Office
                                IP</label>
                            <p class="text-xs text-slate-500">Selected employees will be required to match this IP (or
                                another assigned IP) for Check-In/Out.</p>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" onclick="toggleVisibleEmployees(true)"
                                class="px-2.5 py-1 bg-indigo-50 text-indigo-600 hover:bg-indigo-100 rounded text-xs font-bold">Select
                                Visible</button>
                            <button type="button" onclick="toggleVisibleEmployees(false)"
                                class="px-2.5 py-1 bg-slate-100 text-slate-600 hover:bg-slate-200 rounded text-xs font-bold">Clear
                                Visible</button>
                        </div>
                    </div>

                    <!-- Filter Bar Inside Modal -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mb-3">
                        <input type="text" id="empSearchInput" oninput="filterEmployeeCheckboxes()"
                            placeholder="Search employee name or ID..."
                            class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                        <select id="empDeptFilter" onchange="filterEmployeeCheckboxes()"
                            class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                            <option value="">All Departments</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->dept_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div
                        class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-60 overflow-y-auto p-2 bg-slate-50 rounded-xl border border-slate-200">
                        @foreach ($employees as $emp)
                            <label
                                class="emp-checkbox-row flex items-center gap-2.5 p-2 bg-white rounded-lg border border-slate-200 hover:border-indigo-300 cursor-pointer transition-all"
                                data-name="{{ strtolower($emp->emp_name . ' ' . $emp->emp_id) }}"
                                data-dept="{{ $emp->department_id }}">
                                <input type="checkbox" name="employee_ids[]" value="{{ $emp->id }}"
                                    class="emp-ip-checkbox w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                                <div class="overflow-hidden">
                                    <p class="text-xs font-bold text-slate-800 truncate">{{ $emp->emp_name }}</p>
                                    <p class="text-[10px] text-slate-400 truncate">{{ $emp->emp_id }} &bull;
                                        {{ $emp->department->dept_name ?? 'No Dept' }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" onclick="closeIpModal()"
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg font-semibold text-sm">Cancel</button>
                    <button type="submit" id="ipSubmitBtn"
                        class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold text-sm shadow-sm">Save
                        Office IP</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const ipModal = document.getElementById('ipModal');
        const ipModalContent = document.getElementById('ipModalContent');
        const ipForm = document.getElementById('ipForm');
        const ipMethodContainer = document.getElementById('ipMethodContainer');
        const updateIpUrl = "{{ route('admin.office-ips.update', '__ID__') }}";
        const toggleIpUrl = "{{ route('admin.office-ips.toggle', '__ID__') }}";

        async function fetchAdminPublicIp() {
            const btn = document.getElementById('fetchIpBtn');
            const input = document.getElementById('f_ip_address');

            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Fetching...';

            try {
                const response = await fetch('https://api64.ipify.org?format=json');
                const data = await response.json();
                input.value = data.ip;
                btn.innerHTML = `Use My IP (${data.ip})`;
            } catch (error) {
                btn.innerHTML = 'Fetch Failed';
                Swal.fire('Error', 'Could not determine your public IP automatically.', 'error');
            }
        }

        function switchIpTab(tab) {
            document.querySelectorAll('.ip-content').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('.ip-tab').forEach(el => {
                el.className =
                    'ip-tab px-4 py-2 rounded-lg text-sm font-bold text-slate-600 hover:bg-slate-50 transition-all flex items-center gap-2';
            });
            document.getElementById('content-' + tab).classList.remove('hidden');
            document.getElementById('tab-' + tab).className =
                'ip-tab px-4 py-2 rounded-lg text-sm font-bold bg-indigo-600 text-white shadow-sm transition-all flex items-center gap-2';
        }

        function openIpModal(mode, data = null, assignedEmpIds = []) {
            ipModal.classList.remove('hidden');
            setTimeout(() => {
                ipModal.classList.remove('opacity-0');
                ipModalContent.classList.remove('scale-95');
            }, 10);

            document.querySelectorAll('.emp-ip-checkbox').forEach(cb => cb.checked = false);
            document.getElementById('empSearchInput').value = '';
            document.getElementById('empDeptFilter').value = '';
            filterEmployeeCheckboxes();


            if (mode === 'add') {
                document.getElementById('ipModalTitle').textContent = 'Add Office IP & Assign Employees';
                document.getElementById('ipSubmitBtn').textContent = 'Save Office IP';
                ipForm.action = "{{ route('admin.office-ips.store') }}";
                ipMethodContainer.innerHTML = '';
                document.getElementById('f_office_name').value = '';
                document.getElementById('f_ip_address').value = '';
                document.getElementById('f_notes').value = '';
            } else {
                document.getElementById('ipModalTitle').textContent = 'Edit Office IP: ' + data.office_name;
                document.getElementById('ipSubmitBtn').textContent = 'Update Office IP';
                ipForm.action = `${updateIpUrl.replace('__ID__', data.id)}`;
                ipMethodContainer.innerHTML = '<input type="hidden" name="_method" value="PUT">';
                document.getElementById('f_office_name').value = data.office_name;
                document.getElementById('f_ip_address').value = data.ip_address;
                document.getElementById('f_notes').value = data.notes || '';

                const idSet = assignedEmpIds.map(id => parseInt(id));
                document.querySelectorAll('.emp-ip-checkbox').forEach(cb => {
                    if (idSet.includes(parseInt(cb.value))) cb.checked = true;
                });
            }
        }

        function closeIpModal() {
            ipModal.classList.add('opacity-0');
            ipModalContent.classList.add('scale-95');
            setTimeout(() => ipModal.classList.add('hidden'), 300);
        }

        function filterEmployeeCheckboxes() {
            const q = document.getElementById('empSearchInput').value.toLowerCase().trim();
            const dept = document.getElementById('empDeptFilter').value;

            document.querySelectorAll('.emp-checkbox-row').forEach(row => {
                const matchName = !q || row.getAttribute('data-name').includes(q);
                const matchDept = !dept || row.getAttribute('data-dept') === dept;
                row.style.display = (matchName && matchDept) ? 'flex' : 'none';
            });
        }

        function toggleVisibleEmployees(state) {
            document.querySelectorAll('.emp-checkbox-row').forEach(row => {
                if (row.style.display !== 'none') {
                    const cb = row.querySelector('.emp-ip-checkbox');
                    if (cb) cb.checked = state;
                }
            });
        }

        function toggleIpStatus(id, btn) {
            fetch(toggleIpUrl.replace('__ID__', id), {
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
                            knob.classList.replace('translate-x-0', 'translate-x-4');
                            label.textContent = 'Active';
                            label.classList.replace('text-slate-400', 'text-emerald-600');
                        } else {
                            btn.classList.replace('bg-emerald-500', 'bg-slate-300');
                            knob.classList.replace('translate-x-4', 'translate-x-0');
                            label.textContent = 'Disabled';
                            label.classList.replace('text-emerald-600', 'text-slate-400');
                        }
                    }
                });
        }
    </script>
@endsection
