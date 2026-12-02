@extends('layouts.admin')
@section('title', 'System Audit Logs')
@section('header_title', 'System Activity & Audit Logs')

@section('content')
    <div class="max-w-7xl mx-auto space-y-3">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">System Audit Trail</h2>
            <p class="text-sm text-slate-500 mt-1">Monitor all additions, edits, approvals and deletions performed by Admins,
                HR and Managers.</p>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-3">
            <form action="{{ route('admin.audit-logs.index') }}" method="GET"
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Performed
                        By</label>
                    <select name="admin_id"
                        class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                        <option value="">All Users</option>
                        @foreach ($admins as $adm)
                            <option value="{{ $adm->id }}" {{ request('admin_id') == $adm->id ? 'selected' : '' }}>
                                {{ $adm->name }} ({{ $adm->role_type }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Module</label>
                    <select name="module"
                        class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                        <option value="">All Modules</option>
                        @foreach ($modules as $mod)
                            <option value="{{ $mod }}" {{ request('module') == $mod ? 'selected' : '' }}>
                                {{ $mod }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Action
                        Type</label>
                    <select name="action"
                        class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                        <option value="">All Actions</option>
                        @foreach ($actions as $act)
                            <option value="{{ $act }}" {{ request('action') == $act ? 'selected' : '' }}>
                                {{ $act }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">From
                        Date</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}"
                        class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ request('to_date') }}"
                        class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                </div>
                <div class="flex gap-2">
                    <button type="submit"
                        class="flex-1 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-sm transition-colors">
                        Filter
                    </button>
                    <a href="{{ route('admin.audit-logs.index') }}"
                        class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition-colors flex items-center justify-center"
                        title="Reset">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </form>
        </div>

        <!-- Compact Audit Logs Table -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse whitespace-nowrap">
                    <thead>
                        <tr
                            class="bg-slate-100 text-slate-500 text-[10px] uppercase tracking-wider border-b border-slate-200">
                            <th class="px-3 py-2.5 font-bold">Timestamp & IP</th>
                            <th class="px-3 py-2.5 font-bold">User (Role)</th>
                            <th class="px-3 py-2.5 font-bold">Module</th>
                            <th class="px-3 py-2.5 font-bold text-center">Action</th>
                            <th class="px-3 py-2.5 font-bold w-full">Activity Description</th>
                            <th class="px-3 py-2.5 font-bold text-right">Data</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs font-medium font-mono">
                        @forelse($logs as $log)
                            @php
                                $actionColor = 'text-slate-600 bg-slate-100';
                                if ($log->action === 'Created' || $log->action === 'Generated') {
                                    $actionColor = 'text-emerald-700 bg-emerald-50';
                                } elseif ($log->action === 'Updated') {
                                    $actionColor = 'text-blue-700 bg-blue-50';
                                } elseif ($log->action === 'Deleted') {
                                    $actionColor = 'text-rose-700 bg-rose-50';
                                } elseif ($log->action === 'Status Toggled') {
                                    $actionColor = 'text-amber-700 bg-amber-50';
                                }
                            @endphp
                            <tr class="hover:bg-slate-50 transition-colors align-middle">
                                <!-- Condensed Timestamp & IP -->
                                <td class="px-3 py-2 text-slate-500">
                                    {{ $log->created_at->format('Y-m-d H:i') }} <span class="text-slate-300 mx-1">|</span>
                                    {{ $log->ip_address }}
                                </td>

                                <!-- Combined Name and Role -->
                                <td class="px-3 py-2 text-slate-800">
                                    {{ $log->admin_name }} <span
                                        class="text-[10px] text-indigo-500">({{ $log->admin_role }})</span>
                                </td>

                                <!-- Module -->
                                <td class="px-3 py-2 text-slate-600">
                                    {{ $log->module }}
                                </td>

                                <!-- Compact Action Badge -->
                                <td class="px-3 py-2 text-center">
                                    <span
                                        class="px-2 py-0.5 rounded text-[10px] uppercase font-bold tracking-wider {{ $actionColor }}">
                                        {{ $log->action }}
                                    </span>
                                </td>

                                <!-- Description (Takes up remaining width) -->
                                <td class="px-3 py-2 text-slate-700 font-sans text-sm truncate max-w-2xl"
                                    title="{{ $log->description }}">
                                    {{ $log->description }}
                                </td>

                                <!-- Payload Button -->
                                <td class="px-3 py-2 text-right">
                                    @if (!empty($log->payload))
                                        <button
                                            onclick='showPayloadModal(@json($log->payload), @json($log->description))'
                                            class="text-indigo-500 hover:text-indigo-700 font-bold transition-colors">
                                            <i class="fa-solid fa-code"></i>
                                        </button>
                                    @else
                                        <span class="text-slate-300">--</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500 font-sans">
                                    <i class="fa-solid fa-clipboard-list text-2xl mb-2 text-slate-300"></i>
                                    <p>No activity logs recorded yet.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="px-4 py-2 border-t border-slate-100 bg-slate-50 text-xs">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- Payload Inspector Modal -->
    <div id="payloadModal"
        class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm overflow-y-auto w-full h-full flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50">
                <h3 class="font-bold text-slate-800 text-sm" id="payloadTitle">Submitted Data</h3>
                <button onclick="document.getElementById('payloadModal').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <div class="p-5 max-h-[65vh] overflow-y-auto">
                <pre id="payloadContent" class="bg-slate-900 text-emerald-400 p-4 rounded-xl text-xs font-mono overflow-x-auto"></pre>
            </div>
        </div>
    </div>

    <script>
        function showPayloadModal(payload, title) {
            document.getElementById('payloadTitle').textContent = title;
            document.getElementById('payloadContent').textContent = JSON.stringify(payload, null, 2);
            document.getElementById('payloadModal').classList.remove('hidden');
        }
    </script>
@endsection