@extends('layouts.employee')
@section('title', 'Leave Application')
@section('header_title', 'Leave Management')

@section('content')
    <div class="max-w-7xl mx-auto space-y-4 pb-10">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">My Leave Dashboard</h2>
            <p class="text-sm text-slate-500 mt-1">Check your live balances, apply for full or half-day time off, and track
                request statuses.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <!-- Leave Balances -->
            <div class="lg:col-span-1 space-y-2.5">
                <h3 class="font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-wallet text-teal-600"></i> Available Balances
                </h3>
                @forelse($leaveBalances as $balance)
                    <div
                        class="bg-white p-3.5 rounded-2xl shadow-sm border border-slate-100 flex items-center justify-between">
                        <div>
                            <p class="font-bold text-slate-700">{{ $balance->leaveType->name ?? 'Leave' }}</p>
                            <p class="text-xs text-slate-400 mt-0.5">Remaining Balance</p>
                        </div>
                        <div
                            class="w-12 h-12 bg-teal-50 rounded-full flex items-center justify-center border border-teal-100">
                            <span class="text-lg font-extrabold text-teal-600">{{ (float) $balance->balance }}</span>
                        </div>
                    </div>
                @empty
                    <div
                        class="bg-slate-50 border border-slate-200 border-dashed rounded-2xl p-6 text-center text-slate-500">
                        <i class="fa-solid fa-hourglass-half text-3xl mb-2 text-slate-300"></i>
                        <p class="text-sm font-bold text-slate-700">No Leave Balances Assigned Yet</p>
                        <p class="text-xs mt-1">Leave balances are automatically unlocked once your probation confirmation
                            is approved.</p>
                    </div>
                @endforelse
            </div>

            <!-- Apply for Leave Form -->
            <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden h-fit">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/50">
                    <h3 class="font-bold text-slate-800">Apply for Leave</h3>
                </div>
                <form action="{{ route('employee.leaves.apply') }}" method="POST" enctype="multipart/form-data"
                    class="p-5 space-y-4">
                    @csrf
                    @if ($errors->any())
                        <div class="p-3 bg-red-50 text-red-600 border border-red-100 rounded-lg text-xs">
                            <ul class="list-disc pl-5 space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-slate-700 text-sm font-semibold mb-1">Leave Category <span
                                    class="text-red-500">*</span></label>
                            <select name="leave_type_id" id="leave_type_id" required
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-teal-500 text-sm">
                                <option value="">-- Select Category --</option>
                                @foreach ($availableLeaveTypes as $type)
                                    <option value="{{ $type->id }}"
                                        {{ old('leave_type_id') == $type->id ? 'selected' : '' }}>
                                        {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-slate-700 text-sm font-semibold mb-1">Duration Type <span
                                    class="text-red-500">*</span></label>
                            <select name="duration_type" id="duration_type" onchange="handleDurationChange()" required
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-teal-500 text-sm font-semibold">
                                <option value="Full Day" {{ old('duration_type') == 'Full Day' ? 'selected' : '' }}>Full
                                    Day(s)</option>
                                <option value="First Half" {{ old('duration_type') == 'First Half' ? 'selected' : '' }}>Half
                                    Day — First Half (0.5 Day)</option>
                                <option value="Second Half" {{ old('duration_type') == 'Second Half' ? 'selected' : '' }}>
                                    Half Day — Second Half (0.5 Day)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-slate-700 text-sm font-semibold mb-1">Start Date <span
                                    class="text-red-500">*</span></label>
                            <input type="date" name="start_date" id="start_date" required min="{{ date('Y-m-d') }}"
                                value="{{ old('start_date') }}"
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-teal-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-slate-700 text-sm font-semibold mb-1">End Date <span
                                    class="text-red-500">*</span></label>
                            <input type="date" name="end_date" id="end_date" required min="{{ date('Y-m-d') }}"
                                value="{{ old('end_date') }}"
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-teal-500 text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-slate-700 text-sm font-semibold mb-1">Reason for Leave <span
                                    class="text-red-500">*</span></label>
                            <textarea name="reason" id="reason" rows="2" required
                                placeholder="Provide a brief reason for your leave request..."
                                class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-teal-500 text-sm resize-none">{{ old('reason') }}</textarea>
                        </div>
                        <div>
                            <label class="block text-slate-700 text-sm font-semibold mb-1">Supporting Document
                                (Optional)</label>
                            <input type="file" name="attachment" accept=".pdf,image/*"
                                class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-teal-50 file:text-teal-700 file:font-semibold hover:file:bg-teal-100">
                            <p class="text-[10px] text-slate-400 mt-1">Attach medical certificate or proof if applicable
                                (PDF/JPG/PNG, max 5MB).</p>
                        </div>
                    </div>

                    <div class="pt-1">
                        <button type="submit"
                            class="px-6 py-2.5 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-xl shadow-md transition-colors flex items-center justify-center gap-2 text-sm">
                            <i class="fa-regular fa-paper-plane"></i> Submit Leave Request
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Request History Section -->
        <div class="pt-2">
            <h3 class="font-bold text-slate-800 mb-3 flex items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left text-teal-600"></i> My Leave History
            </h3>
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead
                            class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200 tracking-wider">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Date Requested</th>
                                <th class="px-4 py-3 font-semibold">Leave Category</th>
                                <th class="px-4 py-3 font-semibold">Duration</th>
                                <th class="px-4 py-3 font-semibold text-center">Days</th>
                                <th class="px-4 py-3 font-semibold">Reason & Document</th>
                                <th class="px-4 py-3 font-semibold text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($leaveRequests as $req)
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="px-4 py-3 text-slate-600 font-medium">
                                        {{ $req->created_at->format('M d, Y') }}</td>
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-slate-800">{{ $req->leaveType->name ?? 'Leave' }}</p>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-600">
                                            {{ $req->duration_type ?? 'Full Day' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-700 font-medium">
                                        {{ $req->start_date->format('M d') }} - {{ $req->end_date->format('M d, Y') }}
                                    </td>
                                    <td class="px-4 py-3 text-center font-extrabold text-teal-600">
                                        {{ (float) $req->days }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="text-xs text-slate-600 max-w-xs" title="{{ $req->reason }}">
                                            {{ $req->reason }}</p>
                                        @if ($req->attachment_path)
                                            <a href="{{ asset($req->attachment_path) }}" target="_blank"
                                                class="inline-flex items-center gap-1 text-[11px] font-bold text-teal-600 hover:underline mt-1">
                                                <i class="fa-solid fa-paperclip"></i> View Attachment
                                            </a>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if ($req->status == 'Pending')
                                            <span
                                                class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-700 border border-amber-200">Pending</span>
                                        @elseif($req->status == 'Approved')
                                            <span
                                                class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">Approved</span>
                                        @else
                                            <span
                                                class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-red-100 text-red-700 border border-red-200">Rejected</span>
                                            @if ($req->admin_remark)
                                                <p class="text-[10px] text-red-500 mt-1"
                                                    title="{{ $req->admin_remark }}">
                                                    {{ Str::limit($req->admin_remark, 35) }}</p>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                                        <i class="fa-solid fa-inbox text-3xl mb-3 text-slate-300"></i>
                                        <p>You have not submitted any leave requests.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        const startInput = document.getElementById('start_date');
        const endInput = document.getElementById('end_date');
        const durationSelect = document.getElementById('duration_type');

        startInput.addEventListener('change', function() {
            endInput.min = this.value;
            if (!endInput.value || durationSelect.value !== 'Full Day' || endInput.value < this.value) {
                endInput.value = this.value;
            }
        });

        function handleDurationChange() {
            if (durationSelect.value !== 'Full Day' && startInput.value) {
                endInput.value = startInput.value;
            }
        }
    </script>
@endsection