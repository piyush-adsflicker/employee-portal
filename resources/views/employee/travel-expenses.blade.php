@extends('layouts.employee')
@section('title', 'Travel & Expenses')
@section('header_title', 'Travel & Expense Claims')

@section('content')
    <div class="max-w-7xl mx-auto space-y-4 pb-8">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-2">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Travel & Expenses</h2>
                <p class="text-sm text-slate-500 mt-1">Manage your official travel plans and submit reimbursement claims.</p>
            </div>
            <div class="flex gap-2">
                <button onclick="openModal('travelModal')"
                    class="px-3 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold transition-colors shadow-sm flex items-center gap-2">
                    <i class="fa-solid fa-plane"></i> Request Travel
                </button>
                <button onclick="openModal('expenseModal')"
                    class="px-3 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-sm font-bold transition-colors shadow-sm flex items-center gap-2">
                    <i class="fa-solid fa-receipt"></i> Claim Expense
                </button>
            </div>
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
                class="module-tab px-4 py-2 rounded-lg text-sm font-bold bg-indigo-600 text-white shadow-md shadow-indigo-500/20 transition-all flex items-center gap-2">
                <i class="fa-solid fa-plane-departure"></i> Travel Requests ({{ $travelRequests->count() }})
            </button>
            <button onclick="switchTab('expenses')" id="tab-expenses"
                class="module-tab px-4 py-2 rounded-lg text-sm font-bold text-slate-600 hover:bg-slate-50 transition-all flex items-center gap-2">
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
                                <th class="px-4 py-3 font-semibold">Travel Details</th>
                                <th class="px-4 py-3 font-semibold">Itinerary (Dates)</th>
                                <th class="px-4 py-3 font-semibold">Budget & Mode</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse($travelRequests as $req)
                                <tr class="hover:bg-slate-50/50 transition-colors align-top">
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-slate-800">{{ $req->source }} <i
                                                class="fa-solid fa-arrow-right text-slate-400 mx-1 text-[10px]"></i>
                                            {{ $req->destination }}</p>
                                        <p class="text-xs text-slate-500 mt-1"><strong>Purpose:</strong> {{ $req->purpose }}
                                        </p>
                                        @if ($req->project_reference)
                                            <p class="text-[10px] text-indigo-600 font-semibold mt-1"><i
                                                    class="fa-solid fa-briefcase"></i> Project:
                                                {{ $req->project_reference }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-600 font-medium">
                                        <span class="block text-emerald-600"><i
                                                class="fa-solid fa-plane-departure text-[10px] mr-1"></i>
                                            {{ $req->departure_date->format('M d, Y') }}</span>
                                        @if ($req->return_date)
                                            <span class="block text-slate-500 mt-1"><i
                                                    class="fa-solid fa-plane-arrival text-[10px] mr-1"></i>
                                                {{ $req->return_date->format('M d, Y') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <span
                                            class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded text-[11px] font-bold inline-block mb-1">{{ $req->travel_mode }}</span>
                                        <p class="text-xs font-bold text-slate-800">
                                            {{ $req->estimated_budget ? '₹' . number_format($req->estimated_budget, 2) : '' }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($req->status === 'Pending')
                                            <span
                                                class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-full text-[10px] font-bold uppercase">Pending</span>
                                        @elseif($req->status === 'Approved')
                                            <span
                                                class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full text-[10px] font-bold uppercase">Approved</span>
                                        @elseif($req->status === 'Changes Requested')
                                            <span
                                                class="px-2.5 py-1 bg-blue-50 text-blue-700 border border-blue-200 rounded-full text-[10px] font-bold uppercase">Update
                                                Needed</span>
                                        @else
                                            <span
                                                class="px-2.5 py-1 bg-rose-50 text-rose-700 border border-rose-200 rounded-full text-[10px] font-bold uppercase">{{ $req->status }}</span>
                                        @endif

                                        @if ($req->admin_remark)
                                            <div class="mt-2 p-1.5 bg-slate-50 border border-slate-200 rounded text-[10px] text-slate-600 max-w-[200px]"
                                                title="{{ $req->admin_remark }}">
                                                <strong>HR Note:</strong> {{ Str::limit($req->admin_remark, 40) }}
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-12 text-center text-slate-500">
                                        <i class="fa-solid fa-plane text-3xl mb-3 text-slate-300"></i>
                                        <p class="font-medium">No travel requests found.</p>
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
                                <th class="px-4 py-3 font-semibold">Expense Detail</th>
                                <th class="px-4 py-3 font-semibold">Amount</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold text-right">Receipt</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse($expenseClaims as $claim)
                                <tr class="hover:bg-slate-50/50 transition-colors align-top">
                                    <td class="px-4 py-3">
                                        <span
                                            class="px-2 py-0.5 bg-slate-100 text-slate-600 rounded text-[10px] font-bold uppercase tracking-wider mb-1 inline-block">{{ $claim->category }}</span>
                                        <p class="font-semibold text-slate-800">{{ $claim->description }}</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5"><i
                                                class="fa-regular fa-calendar mr-1"></i>
                                            {{ $claim->expense_date->format('M d, Y') }}</p>
                                        @if ($claim->travelRequest)
                                            <p class="text-[10px] text-indigo-600 mt-1"><i class="fa-solid fa-link"></i>
                                                Linked to Travel: {{ $claim->travelRequest->destination }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-slate-800 text-base">{{ $claim->currency }}
                                            {{ number_format($claim->amount, 2) }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($claim->status === 'Pending')
                                            <span
                                                class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-full text-[10px] font-bold uppercase">Pending</span>
                                        @elseif($claim->status === 'Approved')
                                            <span
                                                class="px-2.5 py-1 bg-blue-50 text-blue-700 border border-blue-200 rounded-full text-[10px] font-bold uppercase">Approved
                                                (Unpaid)</span>
                                        @elseif($claim->status === 'Reimbursed')
                                            <span
                                                class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full text-[10px] font-bold uppercase">Reimbursed</span>
                                            <p class="text-[10px] text-slate-500 mt-1 font-mono">Ref:
                                                {{ $claim->payment_reference }}</p>
                                        @elseif($claim->status === 'Needs Correction')
                                            <span
                                                class="px-2.5 py-1 bg-orange-50 text-orange-700 border border-orange-200 rounded-full text-[10px] font-bold uppercase">Needs
                                                Correction</span>
                                        @else
                                            <span
                                                class="px-2.5 py-1 bg-rose-50 text-rose-700 border border-rose-200 rounded-full text-[10px] font-bold uppercase">{{ $claim->status }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if ($claim->receipt_path)
                                            <a href="{{ asset($claim->receipt_path) }}" target="_blank"
                                                class="w-8 h-8 rounded-lg bg-teal-50 text-teal-600 hover:bg-teal-100 transition-colors inline-flex items-center justify-center shadow-sm"
                                                title="View Receipt">
                                                <i class="fa-solid fa-file-invoice"></i>
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-12 text-center text-slate-500">
                                        <i class="fa-solid fa-receipt text-3xl mb-3 text-slate-300"></i>
                                        <p class="font-medium">No expense claims submitted.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal 1: Request Travel -->
    <div id="travelModal"
        class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-sm overflow-y-auto w-full h-full flex items-center justify-center opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl transform scale-95 transition-transform duration-300 m-4"
            id="travelModalContent">
            <div class="flex items-center justify-between p-5 border-b border-slate-100 bg-slate-50/50 rounded-t-2xl">
                <h3 class="font-bold text-slate-800 flex items-center gap-2"><i
                        class="fa-solid fa-plane text-indigo-600"></i> New Travel Request</h3>
                <button onclick="closeModal('travelModal')" class="text-slate-400 hover:text-slate-600"><i
                        class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form action="{{ route('employee.travel-requests.store') }}" method="POST" class="p-5 space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-slate-700 text-sm font-semibold mb-1">Business Purpose <span
                                class="text-red-500">*</span></label>
                        <input type="text" name="purpose" required placeholder="e.g., Annual Client Summit"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-1">Source / From <span
                                class="text-red-500">*</span></label>
                        <input type="text" name="source" required placeholder="e.g., New Delhi"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-1">Destination / To <span
                                class="text-red-500">*</span></label>
                        <input type="text" name="destination" required placeholder="e.g., Mumbai"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-1">Departure Date <span
                                class="text-red-500">*</span></label>
                        <input type="date" name="departure_date" id="dep_date" min="{{ date('Y-m-d') }}" required
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-1">Return Date</label>
                        <input type="date" name="return_date" id="ret_date"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-1">Mode of Travel <span
                                class="text-red-500">*</span></label>
                        <select name="travel_mode" required
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                            <option value="Flight">Flight</option>
                            <option value="Train">Train</option>
                            <option value="Bus">Bus</option>
                            <option value="Cab/Taxi">Cab / Taxi</option>
                            <option value="Personal Vehicle">Personal Vehicle</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-1">Estimated Budget (₹)</label>
                        <input type="number" step="0.01" name="estimated_budget" placeholder="0.00"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-slate-700 text-sm font-semibold mb-1">Project / Client Reference</label>
                        <input type="text" name="project_reference" placeholder="e.g., Project Titan / Acorn Corp"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-slate-700 text-sm font-semibold mb-1">Additional Notes</label>
                        <textarea name="additional_notes" rows="2"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm resize-none focus:ring-2 focus:ring-indigo-500"></textarea>
                    </div>
                </div>
                <div class="pt-3 flex justify-end">
                    <button type="submit"
                        class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg shadow-sm flex items-center gap-2"><i
                            class="fa-solid fa-paper-plane"></i> Submit Request</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 2: Claim Expense -->
    <div id="expenseModal"
        class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-sm overflow-y-auto w-full h-full flex items-center justify-center opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg transform scale-95 transition-transform duration-300 m-4"
            id="expenseModalContent">
            <div class="flex items-center justify-between p-5 border-b border-slate-100 bg-slate-50/50 rounded-t-2xl">
                <h3 class="font-bold text-slate-800 flex items-center gap-2"><i
                        class="fa-solid fa-receipt text-teal-600"></i> Submit Expense Claim</h3>
                <button onclick="closeModal('expenseModal')" class="text-slate-400 hover:text-slate-600"><i
                        class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form action="{{ route('employee.expense-claims.store') }}" method="POST" enctype="multipart/form-data"
                class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-slate-700 text-sm font-semibold mb-1">Link to Travel Request
                        (Optional)</label>
                    <select name="travel_request_id"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-teal-500">
                        <option value="">-- No linked travel --</option>
                        @foreach ($approvedTravels as $travel)
                            <option value="{{ $travel->id }}">{{ $travel->destination }}
                                ({{ $travel->departure_date->format('M d') }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-1">Expense Date <span
                                class="text-red-500">*</span></label>
                        <input type="date" name="expense_date" max="{{ date('Y-m-d') }}" required
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-teal-500">
                    </div>
                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-1">Category <span
                                class="text-red-500">*</span></label>
                        <select name="category" required
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-teal-500">
                            <option value="Meals">Meals</option>
                            <option value="Transport">Transport / Fuel</option>
                            <option value="Accommodation">Accommodation</option>
                            <option value="Client Meeting">Client Meeting</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-slate-700 text-sm font-semibold mb-1">Amount Claimed (₹) <span
                            class="text-red-500">*</span></label>
                    <input type="number" step="0.01" name="amount" required placeholder="0.00"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-teal-500">
                </div>
                <div>
                    <label class="block text-slate-700 text-sm font-semibold mb-1">Description / Business Purpose <span
                            class="text-red-500">*</span></label>
                    <textarea name="description" rows="2" required placeholder="e.g., Lunch with client at XYZ restaurant"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm resize-none focus:ring-2 focus:ring-teal-500"></textarea>
                </div>
                <div>
                    <label class="block text-slate-700 text-sm font-semibold mb-1">Upload Receipt / Bill <span
                            class="text-red-500">*</span></label>
                    <input type="file" name="receipt_file" required accept=".pdf,image/*"
                        class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-teal-50 file:text-teal-700 file:font-semibold hover:file:bg-teal-100">
                </div>

                <div class="pt-3 flex justify-end">
                    <button type="submit"
                        class="px-6 py-2 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-lg shadow-sm flex items-center gap-2"><i
                            class="fa-solid fa-cloud-arrow-up"></i> Upload Claim</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Tab Switching Logic
        function switchTab(tab) {
            document.querySelectorAll('.module-content').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('.module-tab').forEach(el => {
                el.className =
                    'module-tab px-4 py-2 rounded-lg text-sm font-bold text-slate-600 hover:bg-slate-50 transition-all flex items-center gap-2';
            });

            document.getElementById('content-' + tab).classList.remove('hidden');

            const activeColor = tab === 'travel' ? 'bg-indigo-600 shadow-indigo-500/20' : 'bg-teal-600 shadow-teal-500/20';
            document.getElementById('tab-' + tab).className =
                `module-tab px-4 py-2 rounded-lg text-sm font-bold text-white shadow-md transition-all flex items-center gap-2 ${activeColor}`;
        }

        // Modal Logic
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            const content = document.getElementById(modalId + 'Content');
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                content.classList.remove('scale-95');
            }, 10);
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            const content = document.getElementById(modalId + 'Content');
            modal.classList.add('opacity-0');
            content.classList.add('scale-95');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }

        // Auto-fix dates on Travel form
        document.getElementById('dep_date').addEventListener('change', function() {
            const retDate = document.getElementById('ret_date');
            retDate.min = this.value;
            if (retDate.value && retDate.value < this.value) retDate.value = this.value;
        });
    </script>
@endsection