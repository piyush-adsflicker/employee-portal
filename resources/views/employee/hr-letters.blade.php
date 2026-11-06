@extends('layouts.employee')
@section('title', 'HR Letters')
@section('header_title', 'HR Letter Requests')

@section('content')
    <div class="max-w-7xl mx-auto space-y-4 pb-10">
        <div class="mb-3">
            <h2 class="text-2xl font-bold text-slate-800">Document Requests</h2>
            <p class="text-sm text-slate-500 mt-1">Request official documentation from HR and track fulfillment status.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Application Form -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden h-fit sticky top-6">
                    <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/50 flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-teal-100 text-teal-600 flex items-center justify-center"><i
                                class="fa-solid fa-pen-nib"></i></div>
                        <h3 class="font-bold text-slate-800">New Request</h3>
                    </div>

                    <form action="{{ route('employee.hr-letters.store') }}" method="POST" class="p-4 space-y-4">
                        @csrf
                        @if ($errors->any())
                            <div class="p-3 bg-red-50 text-red-600 border border-red-100 rounded-lg text-xs mb-3">
                                <ul class="list-disc pl-4 space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div>
                            <label class="block text-slate-700 text-sm font-semibold mb-1">Letter Type <span
                                    class="text-red-500">*</span></label>
                            <select name="letter_type" required
                                class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-teal-500 text-sm appearance-none">
                                <option value="">-- Select Document --</option>
                                <option value="Bonafide Letter"
                                    {{ old('letter_type') == 'Bonafide Letter' ? 'selected' : '' }}>Bonafide Letter</option>
                                <option value="Address Proof Letter"
                                    {{ old('letter_type') == 'Address Proof Letter' ? 'selected' : '' }}>Address Proof
                                    Letter</option>
                                <option value="Experience Letter"
                                    {{ old('letter_type') == 'Experience Letter' ? 'selected' : '' }}>Experience Letter
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-slate-700 text-sm font-semibold mb-1">Reason / Purpose <span
                                    class="text-red-500">*</span></label>
                            <textarea name="reason" rows="3" required placeholder="Why do you need this letter?"
                                class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-teal-500 text-sm resize-none">{{ old('reason') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-slate-700 text-sm font-semibold mb-1">Additional Notes</label>
                            <textarea name="additional_notes" rows="2" placeholder="Any specific details to include?"
                                class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-teal-500 text-sm resize-none">{{ old('additional_notes') }}</textarea>
                        </div>

                        <div class="pt-1">
                            <button type="submit"
                                class="w-full px-5 py-3 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-xl shadow-sm transition-colors flex items-center justify-center gap-2">
                                <i class="fa-regular fa-paper-plane"></i> Submit Request
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Request Tracking History -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/50 flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center"><i
                                class="fa-solid fa-clock-rotate-left"></i></div>
                        <h3 class="font-bold text-slate-800">My Request History</h3>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr
                                    class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                                    <th class="px-4 py-3 font-semibold">Request Details</th>
                                    <th class="px-4 py-3 font-semibold">Submitted On</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                    <th class="px-4 py-3 font-semibold text-right">Document</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                @forelse($requests as $req)
                                    <tr class="hover:bg-slate-50/50 transition-colors align-top">
                                        <td class="px-4 py-3">
                                            <p class="font-bold text-slate-800">{{ $req->letter_type }}</p>
                                            <p class="text-xs text-slate-500 mt-1 max-w-xs" title="{{ $req->reason }}">
                                                {{ Str::limit($req->reason, 60) }}</p>
                                            @if ($req->admin_remark)
                                                <div
                                                    class="mt-2 p-2 bg-indigo-50 border border-indigo-100 rounded text-[11px] text-indigo-700">
                                                    <strong>HR Note:</strong> {{ $req->admin_remark }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-slate-600 font-medium">
                                            {{ $req->created_at->format('M d, Y') }}
                                        </td>
                                        <td class="px-4 py-3">
                                            @if ($req->status === 'Pending')
                                                <span
                                                    class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-full text-[10px] font-bold uppercase tracking-wider">Pending</span>
                                            @elseif($req->status === 'In Progress')
                                                <span
                                                    class="px-2.5 py-1 bg-blue-50 text-blue-700 border border-blue-200 rounded-full text-[10px] font-bold uppercase tracking-wider">In
                                                    Progress</span>
                                            @elseif($req->status === 'Completed')
                                                <span
                                                    class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full text-[10px] font-bold uppercase tracking-wider">Completed</span>
                                            @else
                                                <span
                                                    class="px-2.5 py-1 bg-rose-50 text-rose-700 border border-rose-200 rounded-full text-[10px] font-bold uppercase tracking-wider">{{ $req->status }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            @if ($req->status === 'Completed' && $req->document_path)
                                                <a href="{{ asset($req->document_path) }}" target="_blank"
                                                    class="px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-xs font-bold transition-colors shadow-sm inline-flex items-center gap-1.5">
                                                    <i class="fa-solid fa-cloud-arrow-down"></i> Download
                                                </a>
                                            @elseif($req->status === 'Rejected')
                                                <span class="text-[11px] font-bold text-rose-400">Declined</span>
                                            @else
                                                <span class="text-[11px] font-medium text-slate-400">Awaiting Approval</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-12 text-center text-slate-500">
                                            <div class="flex flex-col items-center justify-center">
                                                <i class="fa-solid fa-envelopes-bulk text-4xl text-slate-300 mb-3"></i>
                                                <p class="text-base font-medium">No letter requests submitted.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
