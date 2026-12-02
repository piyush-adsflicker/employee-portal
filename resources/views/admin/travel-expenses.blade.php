@extends('layouts.admin')
@section('title', 'Manage Travel & Expenses')
@section('header_title', 'Travel & Expense Management')

@section('content')
    <div class="max-w-7xl mx-auto space-y-5 pb-12">
        <div class="mb-4">
            <h2 class="text-2xl font-bold text-slate-800">Travel & Expense Administration</h2>
            <p class="text-sm text-slate-500 mt-1">Review employee itineraries, verify receipts, and process reimbursements.
            </p>
        </div>

        @if ($errors->any())
            <div class="p-3 bg-red-50 text-red-600 border border-red-100 rounded-lg text-xs mb-4">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Tab Navigation -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-1.5 flex flex-wrap gap-2">
            <button onclick="switchTab('travel')" id="tab-travel"
                class="module-tab px-5 py-2 rounded-lg text-sm font-bold bg-indigo-600 text-white shadow-md shadow-indigo-500/20 transition-all flex items-center gap-2">
                <i class="fa-solid fa-plane-departure"></i> Travel Requests ({{ $travelRequests->count() }})
            </button>
            <button onclick="switchTab('expenses')" id="tab-expenses"
                class="module-tab px-5 py-2 rounded-lg text-sm font-bold text-slate-600 hover:bg-slate-50 transition-all flex items-center gap-2">
                <i class="fa-solid fa-file-invoice-dollar"></i> Expense Claims ({{ $expenseClaims->count() }})
            </button>
        </div>

        <!-- TAB 1: TRAVEL REQUESTS -->
        <div id="content-travel" class="module-content">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                                <th class="px-5 py-4 font-semibold">Employee</th>
                                <th class="px-5 py-4 font-semibold">Itinerary & Dates</th>
                                <th class="px-5 py-4 font-semibold">Budget & Details</th>
                                <th class="px-5 py-4 font-semibold">Status</th>
                                <th class="px-5 py-4 font-semibold text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse($travelRequests as $req)
                                <tr class="hover:bg-slate-50/50 transition-colors align-top">
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold shrink-0 overflow-hidden">
                                                @if ($req->employee->profile_photo)
                                                    <img src="{{ asset($req->employee->profile_photo) }}"
                                                        class="w-full h-full object-cover">
                                                @else
                                                    {{ substr($req->employee->emp_name, 0, 1) }}
                                                @endif
                                            </div>
                                            <div>
                                                <p class="font-bold text-slate-800">{{ $req->employee->emp_name }}</p>
                                                <p class="text-[11px] text-slate-500">{{ $req->employee->emp_id }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="font-bold text-slate-800">{{ $req->source }} <i
                                                class="fa-solid fa-arrow-right text-slate-400 mx-1 text-[10px]"></i>
                                            {{ $req->destination }}</p>
                                        <p class="text-xs text-slate-500 font-medium mt-1">
                                            {{ $req->departure_date->format('M d') }} -
                                            {{ $req->return_date ? $req->return_date->format('M d, Y') : 'Oneway' }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span
                                            class="px-2 py-0.5 bg-slate-100 text-slate-700 rounded text-[10px] font-bold inline-block mb-1">{{ $req->travel_mode }}</span>
                                        <p class="text-xs font-bold text-slate-800">
                                            {{ $req->estimated_budget ? '₹' . number_format($req->estimated_budget, 2) : '' }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($req->status === 'Pending')
                                            <span
                                                class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-full text-[10px] font-bold uppercase">Pending</span>
                                        @elseif($req->status === 'Approved')
                                            <span
                                                class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full text-[10px] font-bold uppercase">Approved</span>
                                        @else
                                            <span
                                                class="px-2.5 py-1 bg-slate-100 text-slate-600 border border-slate-200 rounded-full text-[10px] font-bold uppercase">{{ $req->status }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        @if (in_array($req->status, ['Pending', 'Changes Requested']))
                                            <button
                                                onclick='openTravelModal(@json($req), @json($req->employee->emp_name))'
                                                class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition-colors inline-flex items-center justify-center text-xs font-bold shadow-sm">
                                                <i class="fa-solid fa-check mr-1.5"></i> Process
                                            </button>
                                        @else
                                            <span
                                                class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg bg-slate-50 text-slate-400 text-xs font-bold border border-slate-100 cursor-not-allowed">
                                                <i class="fa-solid fa-lock mr-1.5"></i> Closed
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-12 text-center text-slate-500">
                                        <i class="fa-solid fa-plane text-3xl mb-3 text-slate-300"></i>
                                        <p class="font-medium">No travel requests pending.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 2: EXPENSE CLAIMS -->
        <div id="content-expenses" class="module-content hidden">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                                <th class="px-5 py-4 font-semibold">Employee</th>
                                <th class="px-5 py-4 font-semibold">Expense Detail</th>
                                <th class="px-5 py-4 font-semibold">Amount</th>
                                <th class="px-5 py-4 font-semibold">Status</th>
                                <th class="px-5 py-4 font-semibold text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse($expenseClaims as $claim)
                                <tr class="hover:bg-slate-50/50 transition-colors align-top">
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-8 h-8 rounded-full bg-teal-100 text-teal-600 flex items-center justify-center font-bold shrink-0 overflow-hidden">
                                                @if ($claim->employee->profile_photo)
                                                    <img src="{{ asset($claim->employee->profile_photo) }}"
                                                        class="w-full h-full object-cover">
                                                @else
                                                    {{ substr($claim->employee->emp_name, 0, 1) }}
                                                @endif
                                            </div>
                                            <div>
                                                <p class="font-bold text-slate-800">{{ $claim->employee->emp_name }}</p>
                                                <p class="text-[11px] text-slate-500">{{ $claim->employee->emp_id }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span
                                            class="px-2 py-0.5 bg-slate-100 text-slate-600 rounded text-[10px] font-bold uppercase tracking-wider mb-1 inline-block">{{ $claim->category }}</span>
                                        <p class="font-semibold text-slate-800">{{ $claim->description }}</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5">
                                            {{ $claim->expense_date->format('M d, Y') }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="font-bold text-slate-800 text-base">{{ $claim->currency }}
                                            {{ number_format($claim->amount, 2) }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($claim->status === 'Pending')
                                            <span
                                                class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-full text-[10px] font-bold uppercase">Pending</span>
                                        @elseif($claim->status === 'Approved')
                                            <span
                                                class="px-2.5 py-1 bg-blue-50 text-blue-700 border border-blue-200 rounded-full text-[10px] font-bold uppercase">Approved
                                                (Unpaid)
                                            </span>
                                        @elseif($claim->status === 'Reimbursed')
                                            <span
                                                class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full text-[10px] font-bold uppercase">Reimbursed</span>
                                        @else
                                            <span
                                                class="px-2.5 py-1 bg-slate-100 text-slate-600 border border-slate-200 rounded-full text-[10px] font-bold uppercase">{{ $claim->status }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-right space-x-1 whitespace-nowrap">
                                        @if ($claim->receipt_path)
                                            <a href="{{ asset($claim->receipt_path) }}" target="_blank"
                                                class="w-8 h-8 rounded-lg bg-teal-50 text-teal-600 hover:bg-teal-100 transition-colors inline-flex items-center justify-center shadow-sm"
                                                title="View Receipt">
                                                <i class="fa-solid fa-file-invoice"></i>
                                            </a>
                                        @endif
                                        @if (!in_array($claim->status, ['Reimbursed', 'Rejected']))
                                            <button
                                                onclick='openExpenseModal(@json($claim), @json($claim->employee->emp_name))'
                                                class="px-3 py-1.5 rounded-lg bg-teal-600 text-white hover:bg-teal-700 transition-colors inline-flex items-center justify-center text-xs font-bold shadow-sm">
                                                <i class="fa-solid fa-check mr-1.5"></i> Process
                                            </button>
                                        @else
                                            <span
                                                class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg bg-slate-50 text-slate-400 text-xs font-bold border border-slate-100 cursor-not-allowed">
                                                <i class="fa-solid fa-lock mr-1.5"></i> Closed
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-12 text-center text-slate-500">
                                        <i class="fa-solid fa-receipt text-3xl mb-3 text-slate-300"></i>
                                        <p class="font-medium">No expense claims pending.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal 1: Process Travel -->
    <div id="processTravelModal"
        class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-sm overflow-y-auto w-full h-full flex items-center justify-center opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl transform scale-95 transition-transform duration-300 m-4"
            id="travelModalContent">
            <div class="flex items-center justify-between p-5 border-b border-slate-100 bg-slate-50/50 rounded-t-2xl">
                <h3 class="font-bold text-slate-800 flex items-center gap-2">Process Travel: <span id="t_emp_name"
                        class="text-indigo-600"></span></h3>
                <button onclick="closeModal('processTravelModal', 'travelModalContent')"
                    class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>

            <form id="travelForm" method="POST" class="p-5 space-y-4">
                @csrf @method('PUT')

                <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 text-sm grid grid-cols-2 gap-4">
                    <div><span class="text-[10px] font-bold text-slate-400 uppercase">Route</span>
                        <p id="t_route" class="font-bold text-slate-700"></p>
                    </div>
                    <div><span class="text-[10px] font-bold text-slate-400 uppercase">Dates</span>
                        <p id="t_dates" class="font-bold text-slate-700"></p>
                    </div>
                    <div><span class="text-[10px] font-bold text-slate-400 uppercase">Purpose</span>
                        <p id="t_purpose" class="text-slate-700"></p>
                    </div>
                    <div><span class="text-[10px] font-bold text-slate-400 uppercase">Est. Budget</span>
                        <p id="t_budget" class="font-bold text-indigo-600"></p>
                    </div>
                    <div class="col-span-2"><span class="text-[10px] font-bold text-slate-400 uppercase">Notes</span>
                        <p id="t_notes" class="text-slate-600 italic"></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4">
                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Update Status <span
                                class="text-red-500">*</span></label>
                        <select name="status" id="t_status" required
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                            <option value="Pending">Pending</option>
                            <option value="Approved">Approved (Allowed to book)</option>
                            <option value="Changes Requested">Changes Requested</option>
                            <option value="Rejected">Rejected</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Remarks / Instructions</label>
                        <textarea name="admin_remark" id="t_remark" rows="2"
                            class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm resize-none focus:ring-2 focus:ring-indigo-500"
                            placeholder="Provide budget limits or reasons..."></textarea>
                    </div>
                </div>
                <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                    <button type="button" onclick="closeModal('processTravelModal', 'travelModalContent')"
                        class="px-5 py-2 text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg font-semibold text-sm transition-colors">Cancel</button>
                    <button type="submit"
                        class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg shadow-sm"><i
                            class="fa-solid fa-save mr-1"></i> Process Request</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 2: Process Expense -->
    <div id="processExpenseModal"
        class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-sm overflow-y-auto w-full h-full flex items-center justify-center opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl transform scale-95 transition-transform duration-300 m-4"
            id="expenseModalContent">
            <div class="flex items-center justify-between p-5 border-b border-slate-100 bg-slate-50/50 rounded-t-2xl">
                <h3 class="font-bold text-slate-800 flex items-center gap-2">Process Expense: <span id="e_emp_name"
                        class="text-teal-600"></span></h3>
                <button onclick="closeModal('processExpenseModal', 'expenseModalContent')"
                    class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>

            <form id="expenseForm" method="POST" class="p-5 space-y-4">
                @csrf @method('PUT')

                <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 text-sm grid grid-cols-2 gap-4">
                    <div><span class="text-[10px] font-bold text-slate-400 uppercase">Category</span>
                        <p id="e_category" class="font-bold text-slate-700"></p>
                    </div>
                    <div><span class="text-[10px] font-bold text-slate-400 uppercase">Amount</span>
                        <p id="e_amount" class="font-bold text-teal-600 text-lg"></p>
                    </div>
                    <div class="col-span-2"><span
                            class="text-[10px] font-bold text-slate-400 uppercase">Description</span>
                        <p id="e_desc" class="text-slate-700"></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4">
                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Update Status <span
                                class="text-red-500">*</span></label>
                        <select name="status" id="e_status" onchange="togglePaymentRef()" required
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-teal-500">
                            <option value="Pending">Pending</option>
                            <option value="Approved">Approved (Ready for payment)</option>
                            <option value="Reimbursed">Reimbursed (Paid)</option>
                            <option value="Needs Correction">Needs Correction</option>
                            <option value="Rejected">Rejected</option>
                        </select>
                    </div>

                    <div id="paymentRefContainer" class="hidden">
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Payment / Transaction Reference
                            <span class="text-red-500">*</span></label>
                        <input type="text" name="payment_reference" id="e_payment_ref"
                            placeholder="e.g. UTR123456789"
                            class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-teal-500">
                    </div>

                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Remarks / Notes</label>
                        <textarea name="admin_remark" id="e_remark" rows="2"
                            class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm resize-none focus:ring-2 focus:ring-teal-500"
                            placeholder="Provide payment notes or reason for rejection..."></textarea>
                    </div>
                </div>

                <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                    <button type="button" onclick="closeModal('processExpenseModal', 'expenseModalContent')"
                        class="px-5 py-2 text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg font-semibold text-sm transition-colors">Cancel</button>
                    <button type="submit"
                        class="px-6 py-2 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-lg shadow-sm"><i
                            class="fa-solid fa-check-to-slot mr-1"></i> Process Claim</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const updateTravelUrl = "{{ route('admin.travel-requests.update', '__ID__') }}";
        const updateExpenseUrl = "{{ route('admin.expense-claims.update', '__ID__') }}";

        function switchTab(tab) {
            document.querySelectorAll('.module-content').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('.module-tab').forEach(el => {
                el.className =
                    'module-tab px-5 py-2 rounded-lg text-sm font-bold text-slate-600 hover:bg-slate-50 transition-all flex items-center gap-2';
            });

            document.getElementById('content-' + tab).classList.remove('hidden');

            const activeColor = tab === 'travel' ? 'bg-indigo-600 shadow-indigo-500/20 text-white' :
                'bg-teal-600 shadow-teal-500/20 text-white';
            document.getElementById('tab-' + tab).className =
                `module-tab px-5 py-2 rounded-lg text-sm font-bold shadow-md transition-all flex items-center gap-2 ${activeColor}`;
        }

        function openTravelModal(data, empName) {
            document.getElementById('t_emp_name').textContent = empName;
            document.getElementById('t_route').textContent = data.source + ' to ' + data.destination;
            document.getElementById('t_dates').textContent = new Date(data.departure_date).toLocaleDateString();
            document.getElementById('t_purpose').textContent = data.purpose;
            document.getElementById('t_budget').textContent = data.estimated_budget ? '₹' + data.estimated_budget : 'N/A';
            document.getElementById('t_notes').textContent = data.additional_notes || 'None';

            document.getElementById('t_status').value = data.status;
            document.getElementById('t_remark').value = data.admin_remark || '';
            document.getElementById('travelForm').action = updateTravelUrl.replace('__ID__', data.id);

            const modal = document.getElementById('processTravelModal');
            const content = document.getElementById('travelModalContent');
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                content.classList.remove('scale-95');
            }, 10);
        }

        function openExpenseModal(data, empName) {
            document.getElementById('e_emp_name').textContent = empName;
            document.getElementById('e_category').textContent = data.category;
            document.getElementById('e_amount').textContent = data.currency + ' ' + parseFloat(data.amount).toFixed(2);
            document.getElementById('e_desc').textContent = data.description;

            document.getElementById('e_status').value = data.status;
            document.getElementById('e_remark').value = data.admin_remark || '';
            document.getElementById('e_payment_ref').value = data.payment_reference || '';
            document.getElementById('expenseForm').action = updateExpenseUrl.replace('__ID__', data.id);

            togglePaymentRef();

            const modal = document.getElementById('processExpenseModal');
            const content = document.getElementById('expenseModalContent');
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                content.classList.remove('scale-95');
            }, 10);
        }

        function togglePaymentRef() {
            const status = document.getElementById('e_status').value;
            const container = document.getElementById('paymentRefContainer');
            const input = document.getElementById('e_payment_ref');

            if (status === 'Reimbursed') {
                container.classList.remove('hidden');
                input.required = true;
            } else {
                container.classList.add('hidden');
                input.required = false;
            }
        }

        function closeModal(modalId, contentId) {
            const modal = document.getElementById(modalId);
            const content = document.getElementById(contentId);
            modal.classList.add('opacity-0');
            content.classList.add('scale-95');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }
    </script>
@endsection
