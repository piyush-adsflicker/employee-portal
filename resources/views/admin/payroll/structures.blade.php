@extends('layouts.admin')
@section('title', 'Salary Structures')
@section('header_title', 'Payroll & Compensation')

@section('content')
    <div class="max-w-7xl mx-auto space-y-4">

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 mb-2">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Salary Structures</h2>
                <p class="text-sm text-slate-500 mt-1">Define monthly earnings, allowances, and deductions for payroll
                    processing.</p>
            </div>
        </div>

         <!-- Tab Navigation -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-1.5 flex flex-wrap gap-2 w-fit mb-4">
            <a href="{{ route('admin.payroll.payslips') }}"
                class="px-5 py-2 rounded-lg text-sm font-bold text-slate-600 hover:bg-slate-50 transition-all flex items-center gap-2">
                <i class="fa-solid fa-file-invoice"></i> Monthly Payslips
            </a>
            <a href="{{ route('admin.payroll.structures') }}"
                class="px-5 py-2 rounded-lg text-sm font-bold bg-indigo-600 text-white shadow-md shadow-indigo-500/20 transition-all flex items-center gap-2">
                <i class="fa-solid fa-list"></i> Salary Structures
            </a>
        </div>

        @if ($errors->any())
            <div class="p-2 bg-red-50 text-red-600 border border-red-100 rounded-lg text-xs mb-4">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                            <th class="px-4 py-3 font-semibold">Employee</th>
                            <th class="px-4 py-3 font-semibold">Annual CTC</th>
                            <th class="px-4 py-3 font-semibold text-emerald-600">Monthly Gross</th>
                            <th class="px-4 py-3 font-semibold text-rose-600">Deductions</th>
                            <th class="px-4 py-3 font-semibold text-indigo-600">Net Payable</th>
                            <th class="px-4 py-3 font-semibold text-right">Configuration</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($employees as $emp)
                            @php
                                $struct = $emp->salaryStructure;
                                $monthlyGross = $struct
                                    ? $struct->basic_pay +
                                        $struct->hra +
                                        $struct->conveyance +
                                        $struct->medical_allowance +
                                        $struct->special_allowance
                                    : 0;
                                $monthlyDeductions = $struct
                                    ? $struct->pf_deduction + $struct->esi_deduction + $struct->tax_deduction
                                    : 0;
                                $netPay = $monthlyGross - $monthlyDeductions;
                            @endphp
                            <tr class="hover:bg-slate-50/50 transition-colors align-top">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <div
                                            class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-lg shrink-0 overflow-hidden">
                                            @if ($emp->profile_photo)
                                                <img src="{{ asset($emp->profile_photo) }}"
                                                    class="w-full h-full object-cover">
                                            @else
                                                {{ substr($emp->emp_name, 0, 1) }}
                                            @endif
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-800">{{ $emp->emp_name }}</p>
                                            <p class="text-[11px] text-slate-500">{{ $emp->emp_id }} &bull;
                                                {{ $emp->designation->designation_name ?? 'Staff' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-bold text-slate-700">₹{{ number_format($emp->salary_ctc, 2) }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($struct)
                                        <span
                                            class="font-bold text-emerald-600">₹{{ number_format($monthlyGross, 2) }}</span>
                                    @else
                                        <span class="text-xs text-slate-400 italic">Not Configured</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($struct)
                                        <span
                                            class="font-bold text-rose-600">₹{{ number_format($monthlyDeductions, 2) }}</span>
                                    @else
                                        <span class="text-xs text-slate-400 italic">Not Configured</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($struct)
                                        <span
                                            class="font-bold text-indigo-600 text-base">₹{{ number_format($netPay, 2) }}</span>
                                    @else
                                        <span class="text-xs text-slate-400 italic">Not Configured</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        onclick='openSalaryModal(@json($emp), @json($struct), {{ $emp->salary_ctc ?? 0 }})'
                                        class="px-3 py-2 rounded-lg {{ $struct ? 'bg-indigo-50 text-indigo-600 hover:bg-indigo-100' : 'bg-amber-50 text-amber-600 hover:bg-amber-100' }} transition-colors inline-flex items-center justify-center text-xs font-bold shadow-sm">
                                        <i class="fa-solid fa-calculator mr-2"></i>
                                        {{ $struct ? 'Edit Structure' : 'Setup Salary' }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center text-slate-500">
                                    <i class="fa-solid fa-users-slash text-3xl mb-3 text-slate-300"></i>
                                    <p class="font-medium">No active employees found.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="salaryModal"
        class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm overflow-y-auto w-full h-full flex items-center justify-center opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-3xl transform scale-95 transition-transform duration-300 m-4"
            id="modalContent">
            <div class="flex items-center justify-between p-3 border-b border-slate-100 bg-slate-50/50 rounded-t-2xl">
                <h3 class="font-bold text-slate-800 flex items-center gap-2"><i
                        class="fa-solid fa-file-invoice-dollar text-indigo-600"></i> Salary Configuration: <span
                        id="m_emp_name" class="text-indigo-600"></span></h3>
                <button onclick="closeSalaryModal()" class="text-slate-400 hover:text-slate-600"><i
                        class="fa-solid fa-xmark text-xl"></i></button>
            </div>

            <form id="salaryForm" method="POST" class="p-4">
                @csrf

                <div class="mb-5 p-2 bg-indigo-50 border border-indigo-100 rounded-xl flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-indigo-800 uppercase tracking-wider mb-1">Annual CTC</p>
                        <p class="text-xl font-extrabold text-indigo-600" id="m_ctc_display">₹0.00</p>
                        <input type="hidden" id="m_ctc_hidden" value="0">
                    </div>
                    <button type="button" onclick="autoCalculate()"
                        class="px-3 py-2 bg-white border border-indigo-200 text-indigo-700 hover:bg-indigo-100 rounded-lg text-xs font-bold shadow-sm transition-colors flex items-center gap-2">
                        <i class="fa-solid fa-wand-magic-sparkles"></i> Auto-Fill Standard Standard (50% Basic)
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    <div class="space-y-3">
                        <h4
                            class="text-sm font-bold text-emerald-600 border-b border-emerald-100 pb-2 flex items-center gap-2">
                            <i class="fa-solid fa-plus-circle"></i> Monthly Earnings
                        </h4>

                        <div>
                            <label class="block text-slate-700 text-xs font-bold uppercase mb-1">Basic Pay <span
                                    class="text-red-500">*</span></label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">₹</span>
                                <input type="number" step="0.01" name="basic_pay" id="basic_pay" required value="0"
                                    class="calc-input w-full pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 font-mono font-bold text-slate-800">
                            </div>
                        </div>
                        <div>
                            <label class="block text-slate-700 text-xs font-bold uppercase mb-1">HRA (House Rent Allowance)
                                <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">₹</span>
                                <input type="number" step="0.01" name="hra" id="hra" required value="0"
                                    class="calc-input w-full pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 font-mono font-bold text-slate-800">
                            </div>
                        </div>
                        <div>
                            <label class="block text-slate-700 text-xs font-bold uppercase mb-1">Conveyance</label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">₹</span>
                                <input type="number" step="0.01" name="conveyance" id="conveyance" required
                                    value="0"
                                    class="calc-input w-full pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 font-mono font-bold text-slate-800">
                            </div>
                        </div>
                        <div>
                            <label class="block text-slate-700 text-xs font-bold uppercase mb-1">Medical Allowance</label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">₹</span>
                                <input type="number" step="0.01" name="medical_allowance" id="medical_allowance"
                                    required value="0"
                                    class="calc-input w-full pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 font-mono font-bold text-slate-800">
                            </div>
                        </div>
                        <div>
                            <label class="block text-slate-700 text-xs font-bold uppercase mb-1">Special Allowance</label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">₹</span>
                                <input type="number" step="0.01" name="special_allowance" id="special_allowance"
                                    required value="0"
                                    class="calc-input w-full pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 font-mono font-bold text-slate-800">
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <h4 class="text-sm font-bold text-rose-600 border-b border-rose-100 pb-2 flex items-center gap-2">
                            <i class="fa-solid fa-minus-circle"></i> Monthly Deductions
                        </h4>

                        <div>
                            <label class="block text-slate-700 text-xs font-bold uppercase mb-1">PF Deduction</label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">₹</span>
                                <input type="number" step="0.01" name="pf_deduction" id="pf_deduction" required
                                    value="0"
                                    class="calc-input w-full pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-rose-500 font-mono font-bold text-slate-800">
                            </div>
                        </div>
                        <div>
                            <label class="block text-slate-700 text-xs font-bold uppercase mb-1">ESI / Insurance</label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">₹</span>
                                <input type="number" step="0.01" name="esi_deduction" id="esi_deduction" required
                                    value="0"
                                    class="calc-input w-full pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-rose-500 font-mono font-bold text-slate-800">
                            </div>
                        </div>
                        <div>
                            <label class="block text-slate-700 text-xs font-bold uppercase mb-1">Tax / TDS</label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">₹</span>
                                <input type="number" step="0.01" name="tax_deduction" id="tax_deduction" required
                                    value="0"
                                    class="calc-input w-full pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-rose-500 font-mono font-bold text-slate-800">
                            </div>
                        </div>

                        <div class="mt-6 p-2 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                            <div class="flex justify-between items-center text-sm font-semibold text-slate-600">
                                <span>Total Gross Earnings:</span>
                                <span id="live_gross" class="text-emerald-600 font-mono font-bold">₹0.00</span>
                            </div>
                            <div
                                class="flex justify-between items-center text-sm font-semibold text-slate-600 border-b border-slate-200 pb-3">
                                <span>Total Deductions:</span>
                                <span id="live_deductions" class="text-rose-600 font-mono font-bold">₹0.00</span>
                            </div>
                            <div class="flex justify-between items-center text-lg font-black text-slate-800 pt-1">
                                <span>Net Payable:</span>
                                <span id="live_net" class="text-indigo-600 font-mono">₹0.00</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-8 flex justify-end gap-2 pt-4 border-t border-slate-100">
                    <button type="button" onclick="closeSalaryModal()"
                        class="px-4 py-2.5 text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg font-semibold text-sm transition-colors">Cancel</button>
                    <button type="submit"
                        class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg shadow-sm flex items-center gap-2"><i
                            class="fa-solid fa-save"></i> Save Salary Structure</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('salaryModal');
        const modalContent = document.getElementById('modalContent');
        const form = document.getElementById('salaryForm');
        const updateSalaryUrl = "{{ route('admin.payroll.update-structure', '__ID__') }}";

        function openSalaryModal(emp, struct, ctc) {
            document.getElementById('m_emp_name').textContent = emp.emp_name;
            document.getElementById('m_ctc_display').textContent = '₹' + parseFloat(ctc).toLocaleString('en-IN', {
                minimumFractionDigits: 2
            });
            document.getElementById('m_ctc_hidden').value = ctc;

            form.action = updateSalaryUrl.replace('__ID__', emp.id);

            document.getElementById('basic_pay').value = struct ? struct.basic_pay : 0;
            document.getElementById('hra').value = struct ? struct.hra : 0;
            document.getElementById('conveyance').value = struct ? struct.conveyance : 0;
            document.getElementById('medical_allowance').value = struct ? struct.medical_allowance : 0;
            document.getElementById('special_allowance').value = struct ? struct.special_allowance : 0;

            document.getElementById('pf_deduction').value = struct ? struct.pf_deduction : 0;
            document.getElementById('esi_deduction').value = struct ? struct.esi_deduction : 0;
            document.getElementById('tax_deduction').value = struct ? struct.tax_deduction : 0;

            updateLiveTotals();

            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                modalContent.classList.remove('scale-95');
            }, 10);
        }

        function closeSalaryModal() {
            modal.classList.add('opacity-0');
            modalContent.classList.add('scale-95');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }

        function autoCalculate() {
            const ctc = parseFloat(document.getElementById('m_ctc_hidden').value);
            if (ctc <= 0) {
                Swal.fire('No CTC Defined', 'Please update the Annual CTC in the employee\'s 360° profile first.',
                    'warning');
                return;
            }

            const monthlyCtc = ctc / 12;

            const basic = Math.round((monthlyCtc * 0.50) * 100) / 100;
            const hra = Math.round((monthlyCtc * 0.20) * 100) / 100;
            const conveyance = 1600;
            const medical = 1250;

            let special = monthlyCtc - (basic + hra + conveyance + medical);
            if (special < 0) special = 0;

            const pf = Math.round((basic * 0.12) * 100) / 100;

            document.getElementById('basic_pay').value = basic.toFixed(2);
            document.getElementById('hra').value = hra.toFixed(2);
            document.getElementById('conveyance').value = conveyance.toFixed(2);
            document.getElementById('medical_allowance').value = medical.toFixed(2);
            document.getElementById('special_allowance').value = special.toFixed(2);
            document.getElementById('pf_deduction').value = pf.toFixed(2);

            updateLiveTotals();
        }

        document.querySelectorAll('.calc-input').forEach(input => {
            input.addEventListener('input', updateLiveTotals);
        });

        function updateLiveTotals() {
            const basic = parseFloat(document.getElementById('basic_pay').value) || 0;
            const hra = parseFloat(document.getElementById('hra').value) || 0;
            const conv = parseFloat(document.getElementById('conveyance').value) || 0;
            const med = parseFloat(document.getElementById('medical_allowance').value) || 0;
            const spec = parseFloat(document.getElementById('special_allowance').value) || 0;

            const pf = parseFloat(document.getElementById('pf_deduction').value) || 0;
            const esi = parseFloat(document.getElementById('esi_deduction').value) || 0;
            const tax = parseFloat(document.getElementById('tax_deduction').value) || 0;

            const gross = basic + hra + conv + med + spec;
            const deductions = pf + esi + tax;
            const net = gross - deductions;

            document.getElementById('live_gross').textContent = '₹' + gross.toLocaleString('en-IN', {
                minimumFractionDigits: 2
            });
            document.getElementById('live_deductions').textContent = '₹' + deductions.toLocaleString('en-IN', {
                minimumFractionDigits: 2
            });
            document.getElementById('live_net').textContent = '₹' + net.toLocaleString('en-IN', {
                minimumFractionDigits: 2
            });
        }
    </script>
@endsection
