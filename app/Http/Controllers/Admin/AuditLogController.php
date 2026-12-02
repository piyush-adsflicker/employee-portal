<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditLog::query()->latest();

        if ($request->filled('admin_id')) {
            $query->where('admin_id', $request->admin_id);
        }

        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $logs = $query->paginate(50)->withQueryString();

        $admins  = Admin::orderBy('name')->get();
        $modules = AuditLog::select('module')->distinct()->orderBy('module')->pluck('module');
        $actions = ['Created', 'Updated', 'Deleted', 'Status Toggled', 'Generated'];

        return view('admin.audit-logs', compact('logs', 'admins', 'modules', 'actions'));
    }
}
