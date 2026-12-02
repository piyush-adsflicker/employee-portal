@extends('layouts.admin')
@section('title', 'Attendance Regularizations')
@section('header_title', 'Attendance Regularization Approvals')

@section('content')
    <div class="max-w-7xl mx-auto space-y-3.5 pb-8">
        <!-- Header Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-xl font-bold text-slate-800">Regularization Requests</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Review missed punch and offsite attendance corrections. Approved requests automatically recalculate
                    shift status and hours.
                </p>
            </div>
            <div class="flex items-center gap-2">
                @if ($admin->isTeamScoped())
                    <span
                        class="px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-users"></i> Reporting Team Only
                    </span>
                @endif
                <a href="{{ route('admin.attendance.index') }}"
                    class="px-3.5 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-semibold shadow-sm inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-calendar-check text-indigo-600"></i> Daily Attendance
                </a>
            </div>
        </div>

        <!-- Status Filter Tabs & Summary Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <a href="{{ route('admin.attendance.regularizations.index', array_merge(request()->except('page'), ['status' => 'Pending'])) }}"
                class="bg-white px-4 py-3 rounded-xl shadow-sm border transition-all flex items-center justify-between {{ $statusFilter === 'Pending' ? 'border-amber-400 ring-2 ring-amber-100' : 'border-slate-100 hover:border-slate-200' }}">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Pending</p>
                    <p class="text-2xl font-extrabold text-amber-600 leading-tight">{{ $stats['pending'] }}</p>
                </div>
                <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fa-solid fa-hourglass-half"></i>
                </div>
            </a>

            <a href="{{ route('admin.attendance.regularizations.index', array_merge(request()->except('page'), ['status' => 'Approved'])) }}"
                class="bg-white px-4 py-3 rounded-xl shadow-sm border transition-all flex items-center justify-between {{ $statusFilter === 'Approved' ? 'border-emerald-400 ring-2 ring-emerald-100' : 'border-slate-100 hover:border-slate-200' }}">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Approved</p>
                    <p class="text-2xl font-extrabold text-emerald-600 leading-tight">{{ $stats['approved'] }}</p>
                </div>
                <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </a>

            <a href="{{ route('admin.attendance.regularizations.index', array_merge(request()->except('page'), ['status' => 'Rejected'])) }}"
                class="bg-white px-4 py-3 rounded-xl shadow-sm border transition-all flex items-center justify-between {{ $statusFilter === 'Rejected' ? 'border-rose-400 ring-2 ring-rose-100' : 'border-slate-100 hover:border-slate-200' }}">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Rejected</p>
                    <p class="text-2xl font-extrabold text-rose-600 leading-tight">{{ $stats['rejected'] }}</p>
                </div>
                <div class="w-9 h-9 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i class="fa-solid fa-circle-xmark"></i>
                </div>
            </a>

            <a href="{{ route('admin.attendance.regularizations.index', array_merge(request()->except('page'), ['status' => 'All'])) }}"
                class="bg-white px-4 py-3 rounded-xl shadow-sm border transition-all flex items-center justify-between {{ $statusFilter === 'All' ? 'border-indigo-400 ring-2 ring-indigo-100' : 'border-slate-100 hover:border-slate-200' }}">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">All Requests</p>
                    <p class="text-2xl font-extrabold text-indigo-600 leading-tight">{{ $stats['all'] }}</p>
                </div>
                <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
            </a>
        </div>

        <!-- Compact Filter Bar -->
        <div class="bg-white p-3.5 rounded-xl shadow-sm border border-slate-100">
            <form action="{{ route('admin.attendance.regularizations.index') }}" method="GET"
                class="flex flex-wrap items-end gap-2.5">
                <input type="hidden" name="status" value="{{ $statusFilter }}">

                <div class="w-full sm:w-52">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Employee</label>
                    <select name="employee_id"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:ring-2 focus:ring-indigo-500">
                        <option value="">All {{ $admin->isTeamScoped() ? 'Team Members' : 'Employees' }}</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}"
                                {{ (string) $employeeId === (string) $emp->id ? 'selected' : '' }}>
                                {{ $emp->emp_name }} ({{ $emp->emp_id }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-40">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">From Date</label>
                    <input type="date" name="from_date" value="{{ $fromDate }}"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="w-full sm:w-40">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ $toDate }}"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="flex gap-2">
                    <button type="submit"
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg text-xs shadow-sm transition-colors">
                        Filter
                    </button>
                    <a href="{{ route('admin.attendance.regularizations.index', ['status' => $statusFilter]) }}"
                        class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold rounded-lg text-xs transition-colors">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Side-by-Side Comparison Table -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr
                            class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b border-slate-200">
                            <th class="px-4 py-2.5 font-semibold">Employee</th>
                            <th class="px-4 py-2.5 font-semibold">Date & Type</th>
                            <th class="px-4 py-2.5 font-semibold">Original Punch</th>
                            <th class="px-4 py-2.5 font-semibold">Requested Punch</th>
                            <th class="px-4 py-2.5 font-semibold">Reason & Remarks</th>
                            <th class="px-4 py-2.5 font-semibold text-right">Status / Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($requests as $req)
                            @php
                                $isSelf = $admin->isSelfEmployee($req->employee_id);
                                $reqDurationMins = (int) abs(
                                    $req->requested_check_in->diffInMinutes($req->requested_check_out),
                                );
                                $reqDurationHrs = round($reqDurationMins / 60, 2);
                            @endphp
                            <tr class="hover:bg-slate-50/50 transition-colors align-top">
                                <!-- Employee -->
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <div
                                            class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-xs shrink-0 overflow-hidden">
                                            @if ($req->employee->profile_photo)
                                                <img src="{{ asset($req->employee->profile_photo) }}"
                                                    class="w-full h-full object-cover">
                                            @else
                                                {{ strtoupper(substr($req->employee->emp_name, 0, 1)) }}
                                            @endif
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-800 text-xs">{{ $req->employee->emp_name }}</p>
                                            <p class="text-[10px] text-slate-400">
                                                {{ $req->employee->emp_id }} &bull;
                                                {{ $req->employee->department->dept_name ?? 'No Dept' }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <!-- Date & Request Type -->
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <p class="font-bold text-slate-800">{{ $req->attendance_date->format('M d, Y') }}</p>
                                    <p class="text-[10px] text-slate-400">{{ $req->attendance_date->format('l') }}</p>
                                    <span
                                        class="inline-block mt-1 px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-100 text-[10px] font-bold">
                                        {{ $req->request_type }}
                                    </span>
                                </td>

                                <!-- Original Punch Snapshot -->
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="space-y-0.5 text-[11px] text-slate-500">
                                        <div>
                                            <span class="font-semibold text-slate-400">In:</span>
                                            <span class="font-mono font-bold text-slate-600">
                                                {{ $req->original_check_in ? $req->original_check_in->format('h:i A') : '--:--' }}
                                            </span>
                                        </div>
                                        <div>
                                            <span class="font-semibold text-slate-400">Out:</span>
                                            <span class="font-mono font-bold text-slate-600">
                                                {{ $req->original_check_out ? $req->original_check_out->format('h:i A') : '--:--' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Requested Corrected Punch -->
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="space-y-0.5 text-[11px]">
                                        <div>
                                            <span class="font-semibold text-emerald-600">In:</span>
                                            <span class="font-mono font-bold text-slate-800">
                                                {{ $req->requested_check_in->format('h:i A') }}
                                            </span>
                                        </div>
                                        <div>
                                            <span class="font-semibold text-emerald-600">Out:</span>
                                            <span class="font-mono font-bold text-slate-800">
                                                {{ $req->requested_check_out->format('h:i A') }}
                                            </span>
                                        </div>
                                        <span
                                            class="inline-block px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-bold text-[10px]">
                                            {{ $reqDurationHrs }} hrs gross
                                        </span>
                                    </div>
                                </td>

                                <!-- Reason & Reviewer Remarks -->
                                <td class="px-4 py-3 max-w-xs">
                                    <p class="text-xs text-slate-700 leading-snug">{{ $req->reason }}</p>
                                    @if ($req->admin_remark)
                                        <div
                                            class="mt-1.5 px-2 py-1 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-600">
                                            <strong>Note:</strong> {{ $req->admin_remark }}
                                        </div>
                                    @endif
                                    @if ($req->reviewer && $req->reviewed_at)
                                        <p class="text-[10px] text-slate-400 mt-1">
                                            Reviewed by {{ $req->reviewer->name }} on
                                            {{ $req->reviewed_at->format('M d, h:i A') }}
                                        </p>
                                    @endif
                                </td>

                                <!-- Status / Action Buttons -->
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if ($req->status === 'Pending')
                                        @if ($isSelf)
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200"
                                                title="You cannot approve or reject your own request">
                                                <i class="fa-solid fa-lock text-[9px]"></i> Own Request
                                            </span>
                                        @else
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button"
                                                    onclick='openDecisionModal({{ $req->id }}, "Approved", @json($req->employee->emp_name), "{{ $req->attendance_date->format('M d, Y') }}", "{{ $req->requested_check_in->format('h:i A') }} - {{ $req->requested_check_out->format('h:i A') }}")'
                                                    class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] shadow-sm transition-colors inline-flex items-center gap-1">
                                                    <i class="fa-solid fa-check"></i> Approve
                                                </button>
                                                <button type="button"
                                                    onclick='openDecisionModal({{ $req->id }}, "Rejected", @json($req->employee->emp_name), "{{ $req->attendance_date->format('M d, Y') }}", "{{ $req->requested_check_in->format('h:i A') }} - {{ $req->requested_check_out->format('h:i A') }}")'
                                                    class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 font-bold text-[11px] transition-colors inline-flex items-center gap-1">
                                                    <i class="fa-solid fa-xmark"></i> Reject
                                                </button>
                                            </div>
                                        @endif
                                    @elseif ($req->status === 'Approved')
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i class="fa-solid fa-check text-[9px]"></i> Approved
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-rose-50 text-rose-700 border border-rose-200">
                                            <i class="fa-solid fa-ban text-[9px]"></i> Rejected
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                    <i class="fa-solid fa-clipboard-check text-3xl text-slate-300 mb-2"></i>
                                    <p class="text-sm font-medium">No regularization requests found for this filter.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Common Sliding-Window Pagination -->
            @include('admin.partials.pagination', ['paginator' => $requests])
        </div>
    </div>

    <!-- Approve / Reject Decision Modal -->
    <div id="decisionModal"
        class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-sm overflow-y-auto w-full h-full flex items-center justify-center opacity-0 transition-opacity duration-300">
        <div id="decisionModalContent"
            class="bg-white rounded-2xl shadow-xl w-full max-w-md transform scale-95 transition-transform duration-300 m-3 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50/50">
                <h3 id="decisionTitle" class="text-sm font-bold text-slate-800">Process Regularization</h3>
                <button type="button" onclick="closeDecisionModal()" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="decisionForm" method="POST" class="p-4 space-y-3.5">
                @csrf
                @method('PUT')
                <input type="hidden" name="status" id="d_status">

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                    <p><span class="text-slate-400 font-semibold">Employee:</span> <strong id="d_emp"
                            class="text-slate-800"></strong></p>
                    <p><span class="text-slate-400 font-semibold">Date:</span> <strong id="d_date"
                            class="text-slate-800"></strong></p>
                    <p><span class="text-slate-400 font-semibold">Requested Timings:</span> <strong id="d_time"
                            class="text-indigo-700 font-mono"></strong></p>
                </div>

                <div id="approveSyncHint"
                    class="hidden p-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-800">
                    <i class="fa-solid fa-rotate mr-1"></i>
                    Approving will immediately create or update the employee's attendance record and recalculate shift
                    status &amp; working hours.
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">
                        Manager / HR Remark <span class="text-slate-400 font-normal">(Optional)</span>
                    </label>
                    <textarea name="admin_remark" id="d_remark" rows="2" maxlength="500"
                        placeholder="Add an optional note for the employee..."
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:ring-2 focus:ring-indigo-500 resize-none"></textarea>
                </div>

                <div class="pt-2.5 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" onclick="closeDecisionModal()"
                        class="px-3.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg font-semibold text-xs">
                        Cancel
                    </button>
                    <button type="submit" id="decisionSubmitBtn"
                        class="px-4 py-1.5 text-white rounded-lg font-bold text-xs shadow-sm transition-colors">
                        Confirm
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const decisionModal = document.getElementById('decisionModal');
        const decisionContent = document.getElementById('decisionModalContent');
        const decisionForm = document.getElementById('decisionForm');
        const processRegUrlTemplate = "{{ route('admin.attendance.regularizations.process', '__ID__') }}";

        function openDecisionModal(id, status, empName, dateLabel, timeRange) {
            decisionForm.action = processRegUrlTemplate.replace('__ID__', id);
            document.getElementById('d_status').value = status;
            document.getElementById('d_emp').textContent = empName;
            document.getElementById('d_date').textContent = dateLabel;
            document.getElementById('d_time').textContent = timeRange;
            document.getElementById('d_remark').value = '';

            const titleEl = document.getElementById('decisionTitle');
            const submitBtn = document.getElementById('decisionSubmitBtn');
            const syncHint = document.getElementById('approveSyncHint');

            if (status === 'Approved') {
                titleEl.innerHTML =
                    '<i class="fa-solid fa-circle-check text-emerald-600 mr-1.5"></i> Approve Regularization';
                submitBtn.textContent = 'Confirm & Sync Attendance';
                submitBtn.className =
                    'px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold text-xs shadow-sm transition-colors';
                syncHint.classList.remove('hidden');
            } else {
                titleEl.innerHTML = '<i class="fa-solid fa-circle-xmark text-rose-600 mr-1.5"></i> Reject Regularization';
                submitBtn.textContent = 'Confirm Rejection';
                submitBtn.className =
                    'px-4 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg font-bold text-xs shadow-sm transition-colors';
                syncHint.classList.add('hidden');
            }

            decisionModal.classList.remove('hidden');
            setTimeout(() => {
                decisionModal.classList.remove('opacity-0');
                decisionContent.classList.remove('scale-95');
            }, 10);
        }

        function closeDecisionModal() {
            decisionModal.classList.add('opacity-0');
            decisionContent.classList.add('scale-95');
            setTimeout(() => decisionModal.classList.add('hidden'), 300);
        }

        decisionModal.addEventListener('click', (e) => {
            if (e.target === decisionModal) closeDecisionModal();
        });
    </script>
@endsection