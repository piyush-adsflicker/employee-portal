@extends('layouts.employee')
@section('title', 'Attendance Regularization')
@section('header_title', 'Attendance Regularization')

@section('content')
    <div class="max-w-7xl mx-auto space-y-3.5 pb-6">
        <!-- Header & Quick Link -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-xl font-bold text-slate-800">Attendance Regularization</h2>
                <p class="text-xs text-slate-500 mt-0.5">Request corrections for missed check-ins, missed check-outs, or
                    offsite work days.</p>
            </div>
            <a href="{{ route('employee.attendance.history') }}"
                class="px-3.5 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 w-fit">
                <i class="fa-solid fa-clock-rotate-left text-teal-600"></i> Attendance History
            </a>
        </div>

        <!-- Status Summary Cards -->
        <div class="grid grid-cols-3 gap-3">
            <div class="bg-white px-3.5 py-2.5 rounded-xl shadow-sm border border-slate-100 flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 text-sm">
                    <i class="fa-solid fa-hourglass-half"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Pending</p>
                    <p class="text-xl font-extrabold text-amber-600 leading-tight">{{ $stats['pending'] }}</p>
                </div>
            </div>
            <div class="bg-white px-3.5 py-2.5 rounded-xl shadow-sm border border-slate-100 flex items-center gap-2.5">
                <div
                    class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 text-sm">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Approved</p>
                    <p class="text-xl font-extrabold text-emerald-600 leading-tight">{{ $stats['approved'] }}</p>
                </div>
            </div>
            <div class="bg-white px-3.5 py-2.5 rounded-xl shadow-sm border border-slate-100 flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0 text-sm">
                    <i class="fa-solid fa-circle-xmark"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Rejected</p>
                    <p class="text-xl font-extrabold text-rose-600 leading-tight">{{ $stats['rejected'] }}</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-3.5">
            <!-- New Regularization Request Form -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden h-fit sticky top-4">
                    <div class="px-4 py-2.5 border-b border-slate-100 bg-slate-50/50 flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-teal-100 text-teal-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-user-clock"></i>
                        </div>
                        <h3 class="font-bold text-slate-800 text-sm">New Regularization Request</h3>
                    </div>

                    <form action="{{ route('employee.regularizations.store') }}" method="POST" class="p-4 space-y-3">
                        @csrf
                        @if ($errors->any())
                            <div class="p-2.5 bg-red-50 text-red-600 border border-red-100 rounded-lg text-xs">
                                <ul class="list-disc pl-4 space-y-0.5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div>
                            <label class="block text-slate-700 text-[11px] font-bold uppercase mb-1">
                                Attendance Date <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="attendance_date" required max="{{ date('Y-m-d') }}"
                                value="{{ old('attendance_date', date('Y-m-d')) }}"
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-teal-500 text-xs">
                        </div>

                        <div>
                            <label class="block text-slate-700 text-[11px] font-bold uppercase mb-1">
                                Request Type <span class="text-red-500">*</span>
                            </label>
                            <select name="request_type" required
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-teal-500 text-xs font-medium">
                                <option value="Missed Check-In"
                                    {{ old('request_type') == 'Missed Check-In' ? 'selected' : '' }}>Missed Check-In
                                </option>
                                <option value="Missed Check-Out"
                                    {{ old('request_type') == 'Missed Check-Out' ? 'selected' : '' }}>Missed Check-Out
                                </option>
                                <option value="Both Punches / Full Day"
                                    {{ old('request_type') == 'Both Punches / Full Day' ? 'selected' : '' }}>Both Punches /
                                    Full Day</option>
                                <option value="Work From Home / On Duty"
                                    {{ old('request_type') == 'Work From Home / On Duty' ? 'selected' : '' }}>Work From
                                    Home / On Duty</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-slate-700 text-[11px] font-bold uppercase mb-1">
                                    Correct Check-In <span class="text-red-500">*</span>
                                </label>
                                <input type="time" name="requested_check_in" required
                                    value="{{ old('requested_check_in', $defaultCheckIn) }}"
                                    class="w-full px-2.5 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-teal-500 text-xs">
                            </div>
                            <div>
                                <label class="block text-slate-700 text-[11px] font-bold uppercase mb-1">
                                    Correct Check-Out <span class="text-red-500">*</span>
                                </label>
                                <input type="time" name="requested_check_out" required
                                    value="{{ old('requested_check_out', $defaultCheckOut) }}"
                                    class="w-full px-2.5 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-teal-500 text-xs">
                            </div>
                        </div>

                        <div>
                            <label class="block text-slate-700 text-[11px] font-bold uppercase mb-1">
                                Reason / Explanation <span class="text-red-500">*</span>
                            </label>
                            <textarea name="reason" rows="2" required minlength="5"
                                placeholder="Explain why your punch was missed or why you worked offsite..."
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-teal-500 text-xs resize-none">{{ old('reason') }}</textarea>
                        </div>

                        <button type="submit"
                            class="w-full px-4 py-2.5 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-xl shadow-sm transition-colors flex items-center justify-center gap-1.5 text-xs">
                            <i class="fa-regular fa-paper-plane"></i> Submit Request
                        </button>
                    </form>
                </div>
            </div>

            <!-- Request Tracking Table -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="px-4 py-2.5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div
                                class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center text-xs">
                                <i class="fa-solid fa-list-check"></i>
                            </div>
                            <h3 class="font-bold text-slate-800 text-sm">My Regularization History</h3>
                        </div>
                        <span
                            class="text-[11px] font-bold text-slate-500 bg-white px-2.5 py-0.5 rounded-full border border-slate-200">
                            {{ $requests->total() }} Total
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr
                                    class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b border-slate-200">
                                    <th class="px-3.5 py-2.5 font-semibold">Date & Type</th>
                                    <th class="px-3.5 py-2.5 font-semibold">Original vs Requested</th>
                                    <th class="px-3.5 py-2.5 font-semibold">Reason & Remarks</th>
                                    <th class="px-3.5 py-2.5 font-semibold text-right">Status & Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($requests as $req)
                                    <tr class="hover:bg-slate-50/50 transition-colors align-top">
                                        <td class="px-3.5 py-2.5 whitespace-nowrap">
                                            <p class="font-bold text-slate-800 text-xs">
                                                {{ $req->attendance_date->format('M d, Y') }}</p>
                                            <span
                                                class="inline-block mt-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold">
                                                {{ $req->request_type }}
                                            </span>
                                        </td>
                                        <td class="px-3.5 py-2.5 whitespace-nowrap text-[11px] space-y-0.5">
                                            <div class="text-slate-400">
                                                <span class="font-bold uppercase text-[9px]">Orig:</span>
                                                {{ $req->original_check_in ? $req->original_check_in->format('h:i A') : '--' }}
                                                &rarr;
                                                {{ $req->original_check_out ? $req->original_check_out->format('h:i A') : '--' }}
                                            </div>
                                            <div class="text-teal-700 font-bold">
                                                <span class="uppercase text-[9px] text-teal-600">Req:</span>
                                                {{ $req->requested_check_in->format('h:i A') }}
                                                &rarr;
                                                {{ $req->requested_check_out->format('h:i A') }}
                                            </div>
                                        </td>
                                        <td class="px-3.5 py-2.5 max-w-xs">
                                            <p class="text-xs text-slate-600 leading-snug">{{ $req->reason }}</p>
                                            @if ($req->admin_remark)
                                                <div
                                                    class="mt-1.5 px-2 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-700">
                                                    <strong>{{ $req->reviewer->name ?? 'Manager/HR' }}:</strong>
                                                    {{ $req->admin_remark }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-3.5 py-2.5 text-right whitespace-nowrap">
                                            @if ($req->status === 'Pending')
                                                <div class="flex flex-col items-end gap-1.5">
                                                    <span
                                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-50 text-amber-700 border border-amber-200">
                                                        <i class="fa-solid fa-clock text-[9px]"></i> Pending
                                                    </span>
                                                    <form id="cancel-reg-{{ $req->id }}"
                                                        action="{{ route('employee.regularizations.destroy', $req->id) }}"
                                                        method="POST">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button"
                                                            onclick="confirmCancelRegularization({{ $req->id }}, '{{ $req->attendance_date->format('M d, Y') }}')"
                                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-600 hover:text-white transition-colors shadow-sm">
                                                            <i class="fa-solid fa-xmark text-[10px]"></i> Cancel
                                                        </button>
                                                    </form>
                                                </div>
                                            @elseif ($req->status === 'Approved')
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    <i class="fa-solid fa-check text-[9px]"></i> Approved
                                                </span>
                                                @if ($req->reviewed_at)
                                                    <p class="text-[10px] text-slate-400 mt-1">
                                                        {{ $req->reviewed_at->format('M d, h:i A') }}</p>
                                                @endif
                                            @else
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-rose-50 text-rose-700 border border-rose-200">
                                                    <i class="fa-solid fa-ban text-[9px]"></i> Rejected
                                                </span>
                                                @if ($req->reviewed_at)
                                                    <p class="text-[10px] text-slate-400 mt-1">
                                                        {{ $req->reviewed_at->format('M d, h:i A') }}</p>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-slate-500">
                                            <i class="fa-solid fa-user-clock text-3xl text-slate-300 mb-2"></i>
                                            <p class="font-medium text-sm">No regularization requests submitted yet.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Common Sliding-Window Pagination -->
                    @include('employee.partials.pagination', ['paginator' => $requests])
                </div>
            </div>
        </div>
    </div>

    <script>
        function confirmCancelRegularization(id, dateLabel) {
            Swal.fire({
                title: 'Cancel Request?',
                text: `Withdraw your pending attendance regularization for ${dateLabel}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'Yes, Cancel It',
                cancelButtonText: 'Keep Request',
                heightAuto: false,
                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-lg px-4 py-2 text-xs font-bold',
                    cancelButton: 'rounded-lg px-4 py-2 text-xs font-bold'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('cancel-reg-' + id).submit();
                }
            });
        }
    </script>
@endsection