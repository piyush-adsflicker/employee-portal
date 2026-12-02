@extends('layouts.employee')
@section('title', 'My Payslips')
@section('header_title', 'My Payslips & Salary Slips')

@section('content')
    <style>
        @media print {
            body * {
                visibility: hidden;
            }

            #payslipModalContent,
            #payslipModalContent * {
                visibility: visible;
            }

            #payslipModal {
                position: absolute !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                height: auto !important;
                overflow: visible !important;
                background: transparent !important;
                padding: 0 !important;
            }

            #payslipModalContent {
                position: relative !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 15px !important;
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                transform: none !important;
            }

            .no-print {
                display: none !important;
            }

            .print-border {
                border-color: #cbd5e1 !important;
            }
        }
    </style>

    @php
        $monthNames = [
            1 => 'January',
            2 => 'February',
            3 => 'March',
            4 => 'April',
            5 => 'May',
            6 => 'June',
            7 => 'July',
            8 => 'August',
            9 => 'September',
            10 => 'October',
            11 => 'November',
            12 => 'December',
        ];
        $latestSlip = $payslips->first();
    @endphp

    <div class="max-w-7xl mx-auto space-y-5 pb-12">
        <!-- Header & Year Filter -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">My Monthly Payslips</h2>
                <p class="text-sm text-slate-500 mt-1">View and download your official monthly salary statements.</p>
            </div>

            @if ($availableYears->isNotEmpty())
                <form action="{{ route('employee.payslips') }}" method="GET" class="flex items-center gap-2">
                    <select name="year" onchange="this.form.submit()"
                        class="px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-sm font-semibold text-slate-700 shadow-sm focus:ring-2 focus:ring-indigo-500">
                        <option value="">All Years</option>
                        @foreach ($availableYears as $yr)
                            <option value="{{ $yr }}" {{ $selectedYear === (int) $yr ? 'selected' : '' }}>
                                Year {{ $yr }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        <!-- Quick Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-4">
                <div
                    class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl shrink-0">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Latest Net Salary</p>
                    <h3 class="text-2xl font-black text-slate-800">
                        ₹{{ $latestSlip ? number_format($latestSlip->net_pay, 2) : '0.00' }}
                    </h3>
                    @if ($latestSlip)
                        <p class="text-xs text-indigo-600 font-semibold mt-0.5">
                            {{ $monthNames[$latestSlip->month] ?? '' }} {{ $latestSlip->year }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-4">
                <div
                    class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                    <i class="fa-solid fa-sack-dollar"></i>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Net Disbursed</p>
                    <h3 class="text-2xl font-black text-emerald-600">
                        ₹{{ number_format($payslips->sum('net_pay'), 2) }}
                    </h3>
                    <p class="text-xs text-slate-400 mt-0.5">{{ $selectedYear ? "In {$selectedYear}" : 'All Time' }}</p>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-4">
                <div
                    class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shrink-0">
                    <i class="fa-solid fa-file-invoice"></i>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Available Payslips</p>
                    <h3 class="text-2xl font-black text-slate-800">{{ $payslips->count() }}</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Ready for download</p>
                </div>
            </div>
        </div>

        <!-- Payslips Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                            <th class="px-5 py-4 font-semibold">Salary Month</th>
                            <th class="px-5 py-4 font-semibold text-center">Paid / LOP Days</th>
                            <th class="px-5 py-4 font-semibold">Gross Earnings</th>
                            <th class="px-5 py-4 font-semibold">Deductions</th>
                            <th class="px-5 py-4 font-semibold text-indigo-600">Net Pay</th>
                            <th class="px-5 py-4 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($payslips as $slip)
                            <tr class="hover:bg-slate-50/50 transition-colors align-middle">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold shrink-0">
                                            <i class="fa-regular fa-calendar-check"></i>
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-800">
                                                {{ $monthNames[$slip->month] ?? '' }} {{ $slip->year }}
                                            </p>
                                            <p class="text-[11px] text-slate-400">
                                                Generated {{ $slip->created_at->format('M d, Y') }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <span
                                        class="bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 rounded-md text-xs font-bold">
                                        {{ (float) $slip->paid_days }} Paid
                                    </span>
                                    @if ($slip->lop_days > 0)
                                        <span
                                            class="bg-rose-50 text-rose-600 border border-rose-200 px-2 py-1 rounded-md text-xs font-bold ml-1">
                                            {{ (float) $slip->lop_days }} LOP
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 font-bold text-emerald-600">
                                    + ₹{{ number_format($slip->gross_earnings, 2) }}
                                </td>
                                <td class="px-5 py-4 font-bold text-rose-500">
                                    - ₹{{ number_format($slip->total_deductions, 2) }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="font-black text-indigo-600 text-base">
                                        ₹{{ number_format($slip->net_pay, 2) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right whitespace-nowrap space-x-1.5">
                                    <button onclick='openPayslipModal(@json($slip), false)'
                                        class="px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-100 transition-colors inline-flex items-center gap-1.5 text-xs font-bold shadow-sm"
                                        title="View Payslip">
                                        <i class="fa-solid fa-eye"></i> View
                                    </button>
                                    <button onclick='openPayslipModal(@json($slip), true)'
                                        class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition-colors inline-flex items-center gap-1.5 text-xs font-bold shadow-sm"
                                        title="Download PDF">
                                        <i class="fa-solid fa-download"></i> Download
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-slate-500">
                                    <i class="fa-solid fa-file-invoice text-3xl mb-3 text-slate-300"></i>
                                    <p class="font-medium">No payslips have been generated for your account yet.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- UNIFIED PAYSLIP PREVIEW & DOWNLOAD MODAL -->
    <div id="payslipModal"
        class="fixed inset-0 z-[100] hidden bg-slate-900/70 backdrop-blur-sm overflow-y-auto w-full h-full flex items-start justify-center p-4 sm:py-8 opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-3xl transform scale-95 transition-transform duration-300 my-auto relative overflow-hidden print:m-0 print:shadow-none print:w-full print:max-w-full"
            id="payslipModalContent">

            <!-- Sticky Modal Action Bar (Hidden when printing) -->
            <div
                class="no-print sticky top-0 z-20 flex items-center justify-between px-6 py-4 border-b border-slate-200 bg-white/95 backdrop-blur rounded-t-xl">
                <h3 class="font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-file-pdf text-red-500"></i> Payslip Preview
                </h3>
                <div class="flex gap-2">
                    <button onclick="window.print()"
                        class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-lg transition-colors shadow-sm flex items-center gap-2">
                        <i class="fa-solid fa-download"></i> Download / Print
                    </button>
                    <button onclick="closePayslipModal()"
                        class="w-8 h-8 text-slate-500 hover:text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg flex items-center justify-center transition-colors">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>

            <!-- Payslip Document Body -->
            <div class="p-6 sm:p-8 print:p-0">
                @php
                    $companyName = $superAdmin->company_name ?? ($superAdmin->name ?? 'Organization Name');
                    $companyLogo = $superAdmin->company_logo ?? null;
                @endphp

                <!-- Header: Company Logo & Name (Without Confidential Badge) -->
                <div
                    class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 border-b-2 print-border border-indigo-600 pb-5 mb-6">
                    <div class="flex items-center gap-4">
                        @if ($companyLogo)
                            <div
                                class="w-16 h-16 rounded-xl border border-slate-200 bg-white flex items-center justify-center p-1.5 shrink-0 overflow-hidden shadow-sm">
                                <img src="{{ asset($companyLogo) }}" alt="{{ $companyName }}"
                                    class="w-full h-full object-contain">
                            </div>
                        @else
                            <div
                                class="w-14 h-14 bg-indigo-600 text-white rounded-xl flex items-center justify-center font-black text-2xl shrink-0">
                                {{ strtoupper(substr($companyName, 0, 1)) }}
                            </div>
                        @endif
                        <div>
                            <h1 class="text-xl sm:text-2xl font-black text-slate-900 uppercase tracking-wide">
                                {{ $companyName }}
                            </h1>
                            <p class="text-sm text-slate-500 font-medium">
                                Official Salary Slip &bull; <span id="ps_month_year"
                                    class="text-indigo-600 font-bold"></span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Employee Info Grid -->
                <div
                    class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-8 mb-6 text-sm bg-slate-50 print:bg-transparent p-4 print:p-0 rounded-lg border border-slate-100 print:border-none">
                    <div class="flex justify-between border-b border-slate-200 print-border pb-1.5">
                        <span class="text-slate-500 font-semibold">Employee Name:</span>
                        <span id="ps_emp_name" class="font-bold text-slate-800 text-right"></span>
                    </div>
                    <div class="flex justify-between border-b border-slate-200 print-border pb-1.5">
                        <span class="text-slate-500 font-semibold">Employee ID:</span>
                        <span id="ps_emp_id" class="font-bold text-slate-800 text-right"></span>
                    </div>
                    <div class="flex justify-between border-b border-slate-200 print-border pb-1.5">
                        <span class="text-slate-500 font-semibold">Designation:</span>
                        <span id="ps_designation" class="font-bold text-slate-800 text-right"></span>
                    </div>
                    <div class="flex justify-between border-b border-slate-200 print-border pb-1.5">
                        <span class="text-slate-500 font-semibold">Department:</span>
                        <span id="ps_department" class="font-bold text-slate-800 text-right"></span>
                    </div>
                    <div class="flex justify-between border-b border-slate-200 print-border pb-1.5">
                        <span class="text-slate-500 font-semibold">Paid Days:</span>
                        <span id="ps_total_days" class="font-bold text-emerald-600 text-right"></span>
                    </div>
                    <div class="flex justify-between border-b border-slate-200 print-border pb-1.5">
                        <span class="text-slate-500 font-semibold">Loss of Pay (LOP) Days:</span>
                        <span id="ps_lop_days" class="font-bold text-rose-600 text-right"></span>
                    </div>
                </div>

                <!-- Salary Breakdown Table -->
                <div class="grid grid-cols-1 sm:grid-cols-2 border-t border-l border-slate-200 print-border mb-6">
                    <!-- Earnings Column -->
                    <div class="border-r border-b sm:border-b-0 border-slate-200 print-border">
                        <div
                            class="bg-indigo-50/50 print:bg-transparent p-2.5 border-b border-slate-200 print-border font-bold text-slate-800 uppercase text-xs tracking-wider">
                            Earnings
                        </div>
                        <div class="p-4 space-y-3 text-sm" id="ps_earnings_container"></div>
                    </div>

                    <!-- Deductions Column -->
                    <div class="border-r border-slate-200 print-border">
                        <div
                            class="bg-rose-50/50 print:bg-transparent p-2.5 border-b border-slate-200 print-border font-bold text-slate-800 uppercase text-xs tracking-wider">
                            Deductions
                        </div>
                        <div class="p-4 space-y-3 text-sm" id="ps_deductions_container"></div>
                    </div>

                    <!-- Earnings Total -->
                    <div
                        class="p-3 border-t border-b border-r border-slate-200 print-border flex justify-between items-center bg-slate-50 print:bg-transparent">
                        <span class="font-bold text-slate-700 text-sm">Gross Earnings:</span>
                        <span id="ps_gross" class="font-bold text-emerald-600 font-mono text-base"></span>
                    </div>

                    <!-- Deductions Total -->
                    <div
                        class="p-3 border-t border-b border-r border-slate-200 print-border flex justify-between items-center bg-slate-50 print:bg-transparent">
                        <span class="font-bold text-slate-700 text-sm">Total Deductions:</span>
                        <span id="ps_deductions" class="font-bold text-rose-600 font-mono text-base"></span>
                    </div>

                    <!-- NET PAY FOOTER -->
                    <div
                        class="sm:col-span-2 p-4 border-b border-r border-slate-200 print-border flex justify-between items-center bg-indigo-50 print:bg-transparent">
                        <span class="font-black text-slate-800 text-base sm:text-lg uppercase">Net Payable Amount:</span>
                        <span id="ps_net" class="font-black text-indigo-700 text-xl sm:text-2xl font-mono"></span>
                    </div>
                </div>

                <!-- Footer Message -->
                <div class="text-center text-xs text-slate-400 mt-8 italic border-t border-slate-100 pt-4">
                    This is a computer-generated payslip from {{ $companyName }} and does not require a physical
                    signature.
                </div>
            </div>
        </div>
    </div>

    <script>
        const modal = document.getElementById('payslipModal');
        const modalContent = document.getElementById('payslipModalContent');

        const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September",
            "October", "November", "December"
        ];

        function openPayslipModal(slip, autoPrint = false) {
            const fmt = new Intl.NumberFormat('en-IN', {
                style: 'currency',
                currency: 'INR'
            });

            document.getElementById('ps_month_year').textContent = `${monthNames[slip.month - 1]} ${slip.year}`;
            document.getElementById('ps_emp_name').textContent = slip.employee.emp_name;
            document.getElementById('ps_emp_id').textContent = slip.employee.emp_id;
            document.getElementById('ps_designation').textContent = slip.employee.designation ? slip.employee.designation
                .designation_name : 'N/A';
            document.getElementById('ps_department').textContent = slip.employee.department ? slip.employee.department
                .dept_name : 'N/A';
            document.getElementById('ps_total_days').textContent = parseFloat(slip.paid_days);
            document.getElementById('ps_lop_days').textContent = parseFloat(slip.lop_days);

            let eHtml = '';
            for (const [key, value] of Object.entries(slip.earnings || {})) {
                if (parseFloat(value) > 0) {
                    eHtml +=
                        `<div class="flex justify-between"><span class="text-slate-600">${key}</span><span class="font-bold text-slate-800 font-mono">${fmt.format(value)}</span></div>`;
                }
            }
            document.getElementById('ps_earnings_container').innerHTML = eHtml ||
                '<p class="text-xs text-slate-400 italic">No earnings recorded</p>';

            let dHtml = '';
            for (const [key, value] of Object.entries(slip.deductions || {})) {
                if (parseFloat(value) > 0) {
                    dHtml +=
                        `<div class="flex justify-between"><span class="text-slate-600">${key}</span><span class="font-bold text-slate-800 font-mono">${fmt.format(value)}</span></div>`;
                }
            }
            document.getElementById('ps_deductions_container').innerHTML = dHtml ||
                '<p class="text-xs text-slate-400 italic">No deductions</p>';

            document.getElementById('ps_gross').textContent = fmt.format(slip.gross_earnings);
            document.getElementById('ps_deductions').textContent = fmt.format(slip.total_deductions);
            document.getElementById('ps_net').textContent = fmt.format(slip.net_pay);

            modal.classList.remove('hidden');
            modal.scrollTop = 0;
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                modalContent.classList.remove('scale-95');

                if (autoPrint) {
                    setTimeout(() => window.print(), 250);
                }
            }, 10);
        }

        function closePayslipModal() {
            modal.classList.add('opacity-0');
            modalContent.classList.add('scale-95');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }

        modal.addEventListener('click', (e) => {
            if (e.target === modal) closePayslipModal();
        });
    </script>
@endsection