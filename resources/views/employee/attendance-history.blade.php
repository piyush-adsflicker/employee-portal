@extends('layouts.employee')

@section('title', 'Attendance History')
@section('header_title', 'Attendance History')

@section('content')
    @php
        $pendingDates = $pendingRegDates ?? [];
        $lockedMonths = $lockedPayrollMonths ?? [];
        $shiftStartDef = $defaultShiftIn ?? '09:00';
        $shiftEndDef = $defaultShiftOut ?? '18:00';
    @endphp

    <div class="max-w-7xl mx-auto space-y-3.5 pb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-xl font-bold text-slate-800">Attendance Records</h2>
                <p class="text-xs text-slate-500 mt-0.5">Review your attendance logs, filter by date range, or request
                    corrections.</p>
            </div>
            <a href="{{ route('employee.regularizations.index') }}"
                class="px-3.5 py-2 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-xl text-xs shadow-sm transition-colors inline-flex items-center gap-1.5 w-fit">
                <i class="fa-solid fa-user-clock"></i> My Regularizations
            </a>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="bg-white px-4 py-3 rounded-xl shadow-sm border border-slate-100 flex flex-col">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Present</span>
                <div class="flex items-end gap-1.5 mt-0.5">
                    <span class="text-2xl font-extrabold text-teal-600 leading-none">{{ $presentCount }}</span>
                    <span class="text-xs text-slate-400 font-medium">Days</span>
                </div>
            </div>
            <div class="bg-white px-4 py-3 rounded-xl shadow-sm border border-slate-100 flex flex-col">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Late</span>
                <div class="flex items-end gap-1.5 mt-0.5">
                    <span class="text-2xl font-extrabold text-amber-500 leading-none">{{ $lateCount }}</span>
                    <span class="text-xs text-slate-400 font-medium">Days</span>
                </div>
            </div>
            <div class="bg-white px-4 py-3 rounded-xl shadow-sm border border-slate-100 flex flex-col">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Absent</span>
                <div class="flex items-end gap-1.5 mt-0.5">
                    <span class="text-2xl font-extrabold text-red-500 leading-none">{{ $absentCount }}</span>
                    <span class="text-xs text-slate-400 font-medium">Days</span>
                </div>
            </div>
            <div class="bg-white px-4 py-3 rounded-xl shadow-sm border border-slate-100 flex flex-col">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">On Leave</span>
                <div class="flex items-end gap-1.5 mt-0.5">
                    <span class="text-2xl font-extrabold text-blue-500 leading-none">{{ $leaveCount }}</span>
                    <span class="text-xs text-slate-400 font-medium">Days</span>
                </div>
            </div>
        </div>

        <div class="bg-white p-3.5 rounded-xl shadow-sm border border-slate-100">
            <form action="{{ route('employee.attendance.history') }}" method="GET"
                class="flex flex-col sm:flex-row items-end gap-2.5">
                <div class="w-full sm:w-auto">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">From Date</label>
                    <div class="relative">
                        <i
                            class="fa-regular fa-calendar absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="date" name="from_date" value="{{ $fromDate }}"
                            class="w-full sm:w-44 pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 text-xs">
                    </div>
                </div>
                <div class="w-full sm:w-auto">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">To Date</label>
                    <div class="relative">
                        <i
                            class="fa-regular fa-calendar absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="date" name="to_date" value="{{ $toDate }}"
                            class="w-full sm:w-44 pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 text-xs">
                    </div>
                </div>
                <div class="w-full sm:w-auto flex gap-2">
                    <button type="submit"
                        class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white font-semibold rounded-lg transition-colors w-full sm:w-auto shadow-sm text-xs">
                        Apply Filter
                    </button>
                    <a href="{{ route('employee.attendance.history') }}"
                        class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 font-semibold rounded-lg transition-colors text-center w-full sm:w-auto text-xs">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr
                            class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b border-slate-200">
                            <th class="px-4 py-2.5 font-semibold">Date</th>
                            <th class="px-4 py-2.5 font-semibold">Check In</th>
                            <th class="px-4 py-2.5 font-semibold">Check Out</th>
                            <th class="px-4 py-2.5 font-semibold text-center">Working Hours</th>
                            <th class="px-4 py-2.5 font-semibold text-center">Status</th>
                            <th class="px-4 py-2.5 font-semibold text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($attendances as $att)
                            @php
                                $dateKey = $att->attendance_date->format('Y-m-d');
                                $monthKey = $att->attendance_date->format('Y-m');
                                $isPending = in_array($dateKey, $pendingDates, true);
                                $isLocked = in_array($monthKey, $lockedMonths, true);
                                $isPastOrToday = !$att->attendance_date->isFuture();
                                $needsReg =
                                    $isPastOrToday &&
                                    (in_array($att->status, ['Absent', 'Late', 'Half Day']) ||
                                        ($att->check_in_time &&
                                            !$att->check_out_time &&
                                            !$att->attendance_date->isToday()));

                                if ($att->check_in_time && !$att->check_out_time) {
                                    $suggestedType = 'Missed Check-Out';
                                } elseif (!$att->check_in_time && $att->check_out_time) {
                                    $suggestedType = 'Missed Check-In';
                                } else {
                                    $suggestedType = 'Both Punches / Full Day';
                                }
                                $prefillIn = $att->check_in_time ? $att->check_in_time->format('H:i') : $shiftStartDef;
                                $prefillOut = $att->check_out_time ? $att->check_out_time->format('H:i') : $shiftEndDef;
                            @endphp
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-4 py-2.5">
                                    <p class="font-bold text-slate-800 text-sm leading-tight">
                                        {{ $att->attendance_date->format('D, d M Y') }}
                                    </p>
                                </td>
                                <td class="px-4 py-2.5 font-medium text-slate-700">
                                    {{ $att->check_in_time ? $att->check_in_time->format('h:i A') : '--' }}
                                </td>
                                <td class="px-4 py-2.5 font-medium text-slate-700">
                                    {{ $att->check_out_time ? $att->check_out_time->format('h:i A') : '--' }}
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <span class="bg-slate-100 text-slate-600 px-2.5 py-1 rounded-md font-bold text-[11px]">
                                        {{ $att->working_hours }} hrs
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    @if ($att->status == 'Present')
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-teal-100 text-teal-700 border border-teal-200">Present</span>
                                    @elseif($att->status == 'Late')
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-700 border border-amber-200">Late</span>
                                    @elseif($att->status == 'Half Day')
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-100 text-orange-700 border border-orange-200">Half
                                            Day</span>
                                    @elseif($att->status == 'Absent')
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-red-100 text-red-700 border border-red-200">Absent</span>
                                    @else
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-100 text-blue-700 border border-blue-200">{{ $att->status }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    @if ($isPending)
                                        <a href="{{ route('employee.regularizations.index') }}"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 transition-colors">
                                            <i class="fa-solid fa-hourglass-half text-[10px]"></i> Reg. Pending
                                        </a>
                                    @elseif ($needsReg && !$isLocked)
                                        <button type="button"
                                            onclick="openQuickRegModal('{{ $dateKey }}', '{{ $att->attendance_date->format('M d, Y') }}', '{{ $suggestedType }}', '{{ $prefillIn }}', '{{ $prefillOut }}')"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-teal-50 text-teal-700 border border-teal-200 hover:bg-teal-600 hover:text-white transition-colors">
                                            <i class="fa-solid fa-pen-to-square"></i> Regularize
                                        </button>
                                    @elseif ($isLocked && $needsReg)
                                        <span class="text-[11px] font-semibold text-slate-400"
                                            title="Payslip finalized for this month">
                                            <i class="fa-solid fa-lock mr-1"></i> Locked
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-300">--</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                    <div class="flex flex-col items-center justify-center">
                                        <i class="fa-solid fa-folder-open text-3xl text-slate-300 mb-2"></i>
                                        <p class="text-sm font-medium">No attendance records found for this period.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @include('employee.partials.pagination', ['paginator' => $attendances])
        </div>
    </div>

    <div id="quickRegModal"
        class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-sm overflow-y-auto w-full h-full flex items-center justify-center opacity-0 transition-opacity duration-300">
        <div id="quickRegModalContent"
            class="bg-white rounded-2xl shadow-xl w-full max-w-md transform scale-95 transition-transform duration-300 m-3 overflow-hidden">
            <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100 bg-slate-50/50">
                <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-user-clock text-teal-600"></i>
                    Regularize: <span id="qr_date_label" class="text-teal-600"></span>
                </h3>
                <button type="button" onclick="closeQuickRegModal()" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form action="{{ route('employee.regularizations.store') }}" method="POST" class="p-4 space-y-3">
                @csrf
                <input type="hidden" name="attendance_date" id="qr_date">

                <div>
                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Request Type *</label>
                    <select name="request_type" id="qr_type" required
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:bg-white focus:ring-2 focus:ring-teal-500">
                        <option value="Missed Check-In">Missed Check-In</option>
                        <option value="Missed Check-Out">Missed Check-Out</option>
                        <option value="Both Punches / Full Day">Both Punches / Full Day</option>
                        <option value="Work From Home / On Duty">Work From Home / On Duty</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Correct Check-In *</label>
                        <input type="time" name="requested_check_in" id="qr_check_in" required
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:bg-white focus:ring-2 focus:ring-teal-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Correct Check-Out
                            *</label>
                        <input type="time" name="requested_check_out" id="qr_check_out" required
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:bg-white focus:ring-2 focus:ring-teal-500">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Reason *</label>
                    <textarea name="reason" id="qr_reason" rows="2" required minlength="5"
                        placeholder="Provide a brief explanation for this attendance correction..."
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:bg-white focus:ring-2 focus:ring-teal-500 resize-none"></textarea>
                </div>

                <div class="pt-2.5 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" onclick="closeQuickRegModal()"
                        class="px-3.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg font-semibold text-xs">
                        Cancel
                    </button>
                    <button type="submit"
                        class="px-4 py-1.5 bg-teal-600 hover:bg-teal-700 text-white rounded-lg font-bold text-xs shadow-sm">
                        Submit Request
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const quickRegModal = document.getElementById('quickRegModal');
        const quickRegContent = document.getElementById('quickRegModalContent');

        function openQuickRegModal(dateVal, dateLabel, reqType, checkIn, checkOut) {
            document.getElementById('qr_date').value = dateVal;
            document.getElementById('qr_date_label').textContent = dateLabel;
            document.getElementById('qr_type').value = reqType;
            document.getElementById('qr_check_in').value = checkIn;
            document.getElementById('qr_check_out').value = checkOut;
            document.getElementById('qr_reason').value = '';

            quickRegModal.classList.remove('hidden');
            setTimeout(() => {
                quickRegModal.classList.remove('opacity-0');
                quickRegContent.classList.remove('scale-95');
            }, 10);
        }

        function closeQuickRegModal() {
            quickRegModal.classList.add('opacity-0');
            quickRegContent.classList.add('scale-95');
            setTimeout(() => quickRegModal.classList.add('hidden'), 300);
        }

        quickRegModal.addEventListener('click', (e) => {
            if (e.target === quickRegModal) closeQuickRegModal();
        });
    </script>
@endsection
