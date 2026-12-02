@extends('layouts.admin')
@section('title', 'Manage Leaves')
@section('header_title', 'Leave Configuration & Balances')

@section('content')
    <div class="space-y-4 max-w-7xl mx-auto pb-12">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-xl font-bold text-slate-800">Leave Policy & Balance Administration</h3>
                <p class="text-sm text-slate-500 mt-0.5">Configure leave policies, view live employee balances, and record
                    manual adjustments.</p>
            </div>

            <!-- Tab Navigation -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-1.5 flex gap-2">
                <button onclick="switchTab('balances')" id="tab-balances"
                    class="tab-btn px-4 py-2 rounded-lg text-sm font-bold bg-indigo-600 text-white shadow-sm transition-all">
                    <i class="fa-solid fa-scale-balanced mr-1.5"></i> Master Balance Dashboard
                </button>
                <button onclick="switchTab('types')" id="tab-types"
                    class="tab-btn px-4 py-2 rounded-lg text-sm font-bold text-slate-600 hover:bg-slate-50 transition-all">
                    <i class="fa-solid fa-sliders mr-1.5"></i> Leave Policies ({{ $leaveTypes->count() }})
                </button>
            </div>
        </div>

        @if ($errors->any())
            <div class="p-3 bg-red-50 text-red-600 border border-red-200 rounded-xl text-xs">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- TAB 1: MASTER BALANCE DASHBOARD & MANUAL ADJUSTMENTS -->
        <div id="content-balances" class="tab-content space-y-5">
            <!-- Master Employee Balance Matrix -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden flex flex-col">
                <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                    <div>
                        <h4 class="font-bold text-slate-800 text-sm">Organization-Wide Live Leave Balances</h4>
                        <p class="text-xs text-slate-500 mt-0.5">Hover over any balance and click the <i
                                class="fa-solid fa-pen text-[10px] mx-1"></i> to update it instantly.</p>
                    </div>
                    <span
                        class="text-xs text-indigo-700 bg-indigo-50 px-3 py-1 rounded-full font-bold border border-indigo-100">
                        {{ $employees->count() }} Active Employees
                    </span>
                </div>
                <div class="overflow-x-auto max-h-120 overflow-y-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead
                            class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200 sticky top-0 z-10">
                            <tr>
                                <th class="px-5 py-3.5 font-bold bg-slate-50">Employee</th>
                                <th class="px-4 py-3.5 font-bold bg-slate-50 text-center">Lifecycle Status</th>
                                @foreach ($leaveTypes as $type)
                                    <th class="px-3 py-3.5 font-bold text-center bg-slate-50">{{ $type->name }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($employees as $emp)
                                @php
                                    $balMap = $emp->leaveBalances->keyBy('leave_type_id');
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="px-5 py-3">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-xs shrink-0 overflow-hidden">
                                                @if ($emp->profile_photo)
                                                    <img src="{{ asset($emp->profile_photo) }}"
                                                        class="w-full h-full object-cover">
                                                @else
                                                    {{ substr($emp->emp_name, 0, 1) }}
                                                @endif
                                            </div>
                                            <div>
                                                <p class="font-bold text-slate-800">{{ $emp->emp_name }}</p>
                                                <p class="text-[11px] text-slate-400">{{ $emp->emp_id }} &bull;
                                                    {{ $emp->department->dept_name ?? 'No Dept' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span
                                            class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $emp->employment_type === 'Full-Time' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                            {{ $emp->employment_type }}
                                        </span>
                                    </td>
                                    @foreach ($leaveTypes as $type)
                                        @php
                                            $val = $balMap->has($type->id) ? (float) $balMap[$type->id]->balance : null;
                                        @endphp
                                        <td class="px-3 py-3 text-center">
                                            <button type="button"
                                                onclick="openQuickEditModal({{ $emp->id }}, {{ $type->id }}, {{ $val ?? 0 }}, '{{ addslashes($emp->emp_name) }}', '{{ addslashes($type->name) }}')"
                                                class="group relative inline-flex items-center justify-center w-14 h-7 rounded-lg {{ !is_null($val) ? 'bg-indigo-50 text-indigo-700 border border-indigo-100' : 'bg-slate-50 text-slate-400 border border-slate-200' }} hover:bg-indigo-600 hover:text-white hover:border-indigo-600 font-extrabold text-xs transition-colors cursor-pointer"
                                                title="Edit {{ $type->name }} Balance">
                                                <span class="group-hover:hidden">{{ !is_null($val) ? $val : '--' }}</span>
                                                <i class="fa-solid fa-pen hidden group-hover:block text-[11px]"></i>
                                            </button>
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 2 + $leaveTypes->count() }}"
                                        class="px-6 py-12 text-center text-slate-500">
                                        <i class="fa-solid fa-users-slash text-3xl mb-3 text-slate-300"></i>
                                        <p class="font-medium">No active employees found.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Manual & Policy Adjustments Audit Log -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/50">
                    <h4 class="font-bold text-slate-800 text-sm"><i
                            class="fa-solid fa-clock-rotate-left text-indigo-600 mr-1.5"></i> Recent Balance Adjustments
                        Ledger</h4>
                </div>
                <div class="overflow-x-auto max-h-72 overflow-y-auto">
                    <table class="w-full text-left text-xs border-collapse whitespace-nowrap">
                        <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200 sticky top-0">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Date</th>
                                <th class="px-5 py-3 font-semibold">Employee</th>
                                <th class="px-5 py-3 font-semibold">Leave Type</th>
                                <th class="px-5 py-3 font-semibold text-center">Adjustment</th>
                                <th class="px-5 py-3 font-semibold text-center">Prev &rarr; New</th>
                                <th class="px-5 py-3 font-semibold">Reason / Note</th>
                                <th class="px-5 py-3 font-semibold text-right">By</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($recentAdjustments as $adj)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3 text-slate-500 font-mono">
                                        {{ $adj->created_at->format('d M Y, H:i') }}</td>
                                    <td class="px-5 py-3 font-bold text-slate-800">{{ $adj->employee->emp_name ?? 'N/A' }}
                                    </td>
                                    <td class="px-5 py-3 font-semibold text-slate-600">{{ $adj->leaveType->name ?? 'N/A' }}
                                    </td>
                                    <td class="px-5 py-3 text-center">
                                        <span
                                            class="px-2 py-0.5 rounded font-bold {{ in_array($adj->adjustment_type, ['Credit', 'Initial Allocation']) ? 'bg-emerald-50 text-emerald-700' : ($adj->adjustment_type === 'Debit' ? 'bg-rose-50 text-rose-700' : 'bg-blue-50 text-blue-700') }}">
                                            {{ $adj->adjustment_type }} ({{ (float) $adj->days }}d)
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-center font-mono font-bold text-slate-700">
                                        {{ (float) $adj->previous_balance }} &rarr; <span
                                            class="text-indigo-600">{{ (float) $adj->new_balance }}</span>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600 max-w-[250px] truncate"
                                        title="{{ $adj->reason }}">{{ $adj->reason }}</td>
                                    <td class="px-5 py-3 text-right text-slate-400">{{ $adj->admin->name ?? 'System' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-8 text-center text-slate-400">No balance adjustments
                                        logged yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 2: LEAVE POLICIES & GLOBAL QUOTA SYNC -->
        <div id="content-types" class="tab-content hidden">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <!-- Create Policy -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 h-fit">
                    <h4 class="font-bold text-slate-800 mb-1">Create Leave Category</h4>
                    <p class="text-xs text-slate-500 mb-4">New leave categories are automatically allocated to confirmed
                        Full-Time employees.</p>
                    <form action="{{ route('admin.leaves.types.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Leave Name *</label>
                            <input type="text" name="name" required placeholder="e.g. Casual Leave"
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Annual Quota (Days)
                                *</label>
                            <input type="number" step="0.5" min="0" name="default_days" required
                                placeholder="e.g. 12"
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <button type="submit"
                            class="w-full px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-sm text-sm">
                            <i class="fa-solid fa-plus mr-1"></i> Create Policy
                        </button>
                    </form>
                </div>

                <!-- Policy Table -->
                <div class="md:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/50">
                        <h4 class="font-bold text-slate-800 text-sm">Configured Leave Policies</h4>
                        <p class="text-xs text-slate-400">Updating an annual quota automatically syncs the difference
                            across all eligible employees.</p>
                    </div>
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                            <tr>
                                <th class="px-5 py-3">Leave Category</th>
                                <th class="px-5 py-3 text-center">Annual Quota</th>
                                <th class="px-5 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-right">Edit / Sync Quota</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($leaveTypes as $type)
                                <tr class="hover:bg-slate-50/50">
                                    <td class="px-5 py-3.5 font-bold text-slate-800">{{ $type->name }}</td>
                                    <td class="px-5 py-3.5 text-center">
                                        <span
                                            class="px-3 py-1 bg-indigo-50 text-indigo-700 rounded-lg font-extrabold text-xs border border-indigo-100">
                                            {{ (float) $type->default_days }} Days / Year
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        <span
                                            class="px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $type->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-50 text-slate-500 border-slate-200' }}">
                                            {{ $type->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <button onclick='openEditTypeModal(@json($type))'
                                            class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition-colors shadow-sm">
                                            <i class="fa-solid fa-pen-to-square mr-1"></i> Edit Quota
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-10 text-center text-slate-400">No leave policies
                                        configured yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Edit Balance Modal -->
    <div id="quickEditBalanceModal"
        class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden transform scale-95 transition-transform duration-300"
            id="quickEditContent">
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50">
                <h3 class="font-bold text-slate-800 text-sm"><i
                        class="fa-solid fa-scale-balanced text-indigo-600 mr-2"></i>Quick Update Balance</h3>
                <button onclick="closeQuickEditModal()" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <form action="{{ route('admin.leaves.balances.update') }}" method="POST" class="p-5 space-y-4"
                onsubmit="this.querySelector('button[type=submit]').disabled = true; this.querySelector('button[type=submit]').innerHTML = '<i class=\'fa-solid fa-spinner fa-spin\'></i> Saving...';">
                @csrf
                <input type="hidden" name="employee_id" id="qe_emp_id">
                <input type="hidden" name="leave_type_id" id="qe_leave_type_id">
                <input type="hidden" name="adjustment_mode" value="Set">

                <div class="bg-indigo-50 p-3.5 rounded-xl border border-indigo-100 mb-2 flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-white text-indigo-600 flex items-center justify-center font-bold text-sm shrink-0 shadow-sm border border-indigo-100"
                        id="qe_initial"></div>
                    <div>
                        <p class="text-[10px] text-indigo-500 font-bold uppercase tracking-wider mb-0.5">Employee & Leave
                            Type</p>
                        <p class="font-bold text-indigo-900 text-sm" id="qe_title_desc"></p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Set Exact New Balance *</label>
                    <div class="flex items-center gap-3">
                        <div class="flex-1">
                            <input type="number" step="0.5" min="0" name="days" id="qe_days" required
                                class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xl font-black text-indigo-600 focus:bg-white focus:ring-2 focus:ring-indigo-500 transition-all text-center">
                        </div>
                        <div
                            class="text-[10px] font-bold text-slate-400 uppercase tracking-wider bg-slate-100 px-4 py-3 rounded-lg border border-slate-200">
                            Current: <span id="qe_current_balance"
                                class="text-slate-700 text-base font-black ml-1"></span>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Reason for Adjustment *</label>
                    <input type="text" name="reason" id="qe_reason" required
                        placeholder="e.g. Granted comp-off for weekend work, Adjusting incorrect allocation..."
                        class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 transition-all">
                </div>

                <div class="flex justify-end gap-2 pt-4 border-t border-slate-100 mt-2">
                    <button type="button" onclick="closeQuickEditModal()"
                        class="px-5 py-2.5 bg-slate-100 text-slate-600 rounded-lg text-sm font-bold transition-colors hover:bg-slate-200">Cancel</button>
                    <button type="submit"
                        class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold shadow-sm flex items-center gap-2">
                        <i class="fa-solid fa-save"></i> Save Balance
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Leave Type & Global Sync Modal -->
    <div id="editTypeModal"
        class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50">
                <h3 class="font-bold text-slate-800">Update Leave Policy & Sync Balances</h3>
                <button onclick="document.getElementById('editTypeModal').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <form id="editTypeForm" method="POST" class="p-5 space-y-4"
                onsubmit="this.querySelector('button[type=submit]').disabled = true; this.querySelector('button[type=submit]').innerHTML = '<i class=\'fa-solid fa-spinner fa-spin\'></i> Saving...';">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Leave Name *</label>
                    <input type="text" name="name" id="et_name" required
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Annual Quota (Days) *</label>
                    <input type="number" step="0.5" min="0" name="default_days" id="et_days" required
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-bold focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Status</label>
                    <select name="is_active" id="et_active"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('editTypeModal').classList.add('hidden')"
                        class="px-4 py-2.5 bg-slate-100 text-slate-600 rounded-lg text-sm font-bold">Cancel</button>
                    <button type="submit"
                        class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold shadow-sm">Save
                        & Sync Balances</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function switchTab(tabId) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('.tab-btn').forEach(el => {
                el.className =
                    'tab-btn px-4 py-2 rounded-lg text-sm font-bold text-slate-600 hover:bg-slate-50 transition-all';
            });
            document.getElementById('content-' + tabId).classList.remove('hidden');
            document.getElementById('tab-' + tabId).className =
                'tab-btn px-4 py-2 rounded-lg text-sm font-bold bg-indigo-600 text-white shadow-sm transition-all';
        }
        const updateTypeUrl = "{{ route('admin.leaves.types.update', '__ID__') }}";

        function openEditTypeModal(type) {
            document.getElementById('editTypeForm').action = `${updateTypeUrl.replace('__ID__', type.id)}`;
            document.getElementById('et_name').value = type.name;
            document.getElementById('et_days').value = parseFloat(type.default_days);
            document.getElementById('et_active').value = type.is_active ? '1' : '0';
            document.getElementById('editTypeModal').classList.remove('hidden');
        }

        function openQuickEditModal(empId, typeId, currentBalance, empName, typeName) {
            // Set form values
            document.getElementById('qe_emp_id').value = empId;
            document.getElementById('qe_leave_type_id').value = typeId;
            document.getElementById('qe_days').value = currentBalance;
            document.getElementById('qe_current_balance').textContent = currentBalance;

            // Set display text and avatar initial
            document.getElementById('qe_title_desc').textContent = empName + ' — ' + typeName;
            document.getElementById('qe_initial').textContent = empName.charAt(0).toUpperCase();

            // Clear previous reason
            document.getElementById('qe_reason').value = '';

            const qeModal = document.getElementById('quickEditBalanceModal');
            const qeContent = document.getElementById('quickEditContent');
            qeModal.classList.remove('hidden');
            setTimeout(() => {
                qeModal.classList.remove('opacity-0');
                qeContent.classList.remove('scale-95');
                // Focus the reason input so the admin can type immediately
                document.getElementById('qe_reason').focus();
            }, 10);
        }

        function closeQuickEditModal() {
            const qeModal = document.getElementById('quickEditBalanceModal');
            const qeContent = document.getElementById('quickEditContent');
            qeModal.classList.add('opacity-0');
            qeContent.classList.add('scale-95');
            setTimeout(() => qeModal.classList.add('hidden'), 300);
        }
    </script>
@endsection
