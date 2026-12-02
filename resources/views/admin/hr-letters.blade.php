@extends('layouts.admin')
@section('title', 'HR Letter Requests')
@section('header_title', 'HR Letter Requests')

@section('content')
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-4 border-b border-slate-100 bg-slate-50/50">
            <h3 class="text-lg font-bold text-slate-800">Employee Letter Requests</h3>
            <p class="text-sm text-slate-500 mt-1">Review, process, and upload official letters requested by employees.</p>
        </div>

        @if ($errors->any())
            <div class="p-3 bg-red-50 text-red-600 border-b border-red-100 text-sm">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                        <th class="px-4 py-3 font-semibold">Employee</th>
                        <th class="px-4 py-3 font-semibold">Request Details</th>
                        <th class="px-4 py-3 font-semibold">Submitted</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($requests as $req)
                        <tr class="hover:bg-slate-50/50 transition-colors align-top">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold shrink-0 overflow-hidden">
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
                            <td class="px-4 py-3">
                                <p class="font-bold text-slate-800">{{ $req->letter_type }}</p>
                                <p class="text-xs text-slate-500 mt-1 max-w-xs" title="{{ $req->reason }}">
                                    {{ Str::limit($req->reason, 50) }}</p>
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
                            <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                @if ($req->status === 'Completed' && $req->document_path)
                                    <a href="{{ asset($req->document_path) }}" target="_blank"
                                        class="w-8 h-8 rounded-lg bg-teal-50 text-teal-600 hover:bg-teal-100 transition-colors inline-flex items-center justify-center"
                                        title="View Document">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </a>
                                @endif

                                @if (in_array($req->status, ['Pending', 'In Progress']))
                                    <button
                                        onclick='openProcessModal(@json($req), @json($req->employee->emp_name))'
                                        class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition-colors inline-flex items-center justify-center text-xs font-bold shadow-sm">
                                        <i class="fa-solid fa-check mr-1.5"></i> Process
                                    </button>
                                @else
                                    <span
                                        class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg bg-slate-50 text-slate-400 text-xs font-bold border border-slate-100 cursor-not-allowed"
                                        title="This request is closed">
                                        <i class="fa-solid fa-lock mr-1.5"></i> Closed
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-500">
                                <div class="flex flex-col items-center justify-center">
                                    <i class="fa-solid fa-inbox text-4xl text-slate-300 mb-2"></i>
                                    <p class="text-base font-medium">No letter requests pending.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Process Request Modal -->
    <div id="processModal"
        class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-sm overflow-y-auto w-full h-full flex items-center justify-center opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl transform scale-95 transition-transform duration-300 m-4"
            id="modalContent">
            <div class="flex items-center justify-between p-4 border-b border-slate-100 bg-slate-50/50 rounded-t-2xl">
                <h3 class="text-lg font-bold text-slate-800">Process Request: <span id="modalEmpName"
                        class="text-indigo-600"></span></h3>
                <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600 transition-colors">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>

            <form id="processForm" method="POST" enctype="multipart/form-data" class="p-4 space-y-4">
                @csrf
                @method('PUT')

                <!-- Read Only Details -->
                <div class="bg-slate-50 p-3 rounded-xl border border-slate-100 mb-3 text-sm">
                    <div class="grid grid-cols-2 gap-3 mb-2">
                        <div>
                            <span class="text-xs font-bold text-slate-400 uppercase">Document Type</span>
                            <p id="disp_type" class="font-bold text-slate-700"></p>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-slate-400 uppercase">Submitted On</span>
                            <p id="disp_date" class="font-bold text-slate-700"></p>
                        </div>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-slate-400 uppercase">Reason for Request</span>
                        <p id="disp_reason" class="text-slate-600 italic"></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4">
                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Update Status <span
                                class="text-red-500">*</span></label>
                        <select name="status" id="status" onchange="toggleFileUpload()" required
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500 text-sm">
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress (Drafting)</option>
                            <option value="Completed">Completed (Upload File)</option>
                            <option value="Rejected">Rejected</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>

                    <div id="fileUploadContainer" class="hidden">
                        <label class="block text-slate-700 text-sm font-semibold mb-2">Upload Final Signed PDF <span
                                class="text-red-500">*</span></label>
                        <input type="file" name="document_file" id="document_file" accept=".pdf"
                            class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:text-emerald-700 file:font-semibold hover:file:bg-emerald-100">
                        <p class="text-[10px] text-slate-400 mt-1"><i class="fa-solid fa-circle-info"></i> Employee will be
                            able to download this file immediately.</p>
                    </div>

                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-2">HR Remarks / Notes</label>
                        <textarea name="admin_remark" id="admin_remark" rows="2"
                            class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm resize-none"
                            placeholder="Provide a reason for rejection or a note for completion..."></textarea>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="button" onclick="closeModal()"
                        class="px-5 py-2 text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg font-semibold transition-colors text-sm">Cancel</button>
                    <button type="submit"
                        class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-semibold transition-colors shadow-sm flex items-center gap-2 text-sm">
                        <i class="fa-solid fa-save"></i> Process Request
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('processModal');
        const modalContent = document.getElementById('modalContent');
        const form = document.getElementById('processForm');
        const fileContainer = document.getElementById('fileUploadContainer');
        const fileInput = document.getElementById('document_file');
        const updateHrLetterUrl = "{{ route('admin.hr-letters.update', '__ID__') }}";

        function openProcessModal(reqData, empName) {
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                modalContent.classList.remove('scale-95');
            }, 10);

            // Set Form Action Route
            form.action = updateHrLetterUrl.replace('__ID__', reqData.id);

            // Populate Read-Only Display
            document.getElementById('modalEmpName').textContent = empName;
            document.getElementById('disp_type').textContent = reqData.letter_type;
            document.getElementById('disp_date').textContent = new Date(reqData.created_at).toLocaleDateString();
            document.getElementById('disp_reason').textContent = reqData.reason;

            // Populate Form Inputs
            document.getElementById('status').value = reqData.status;
            document.getElementById('admin_remark').value = reqData.admin_remark || '';

            toggleFileUpload();
        }

        function closeModal() {
            modal.classList.add('opacity-0');
            modalContent.classList.add('scale-95');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }

        // Show File Input ONLY when "Completed" is selected
        function toggleFileUpload() {
            const status = document.getElementById('status').value;
            if (status === 'Completed') {
                fileContainer.classList.remove('hidden');
                fileInput.required = true;
            } else {
                fileContainer.classList.add('hidden');
                fileInput.required = false;
            }
        }
    </script>
@endsection
