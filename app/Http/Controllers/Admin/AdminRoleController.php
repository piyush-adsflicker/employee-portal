<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminRoleController extends Controller
{
    public static function availableModules(): array
    {
        return [
            'roles'              => ['label' => 'Roles & Sub-Admins', 'icon' => 'fa-user-shield', 'desc' => 'Create and manage administrative accounts and permissions'],
            'departments'        => ['label' => 'Departments', 'icon' => 'fa-building', 'desc' => 'Create and manage organization departments'],
            'designations'       => ['label' => 'Designations', 'icon' => 'fa-id-badge', 'desc' => 'Manage job titles and roles'],
            'employees'          => ['label' => 'Employee 360° CRM', 'icon' => 'fa-users', 'desc' => 'Onboard employees, view 360° profiles, KYC, and timelines'],
            'assets'             => ['label' => 'Asset Management', 'icon' => 'fa-laptop', 'desc' => 'Manage hardware inventory and employee asset allocation'],
            'organization_files' => ['label' => 'Company Files', 'icon' => 'fa-folder-open', 'desc' => 'Upload global or department/role-restricted documents'],
            'hr_letters'         => ['label' => 'HR Letter Requests', 'icon' => 'fa-envelope-open-text', 'desc' => 'Process and upload requested official HR letters'],
            'travel_expenses'    => ['label' => 'Travel & Expenses', 'icon' => 'fa-plane-circle-check', 'desc' => 'Approve travel requests and process expense reimbursements'],
            'shifts'             => ['label' => 'Shifts', 'icon' => 'fa-clock', 'desc' => 'Configure work shifts, grace periods, and timings'],
            'holidays'           => ['label' => 'Holidays', 'icon' => 'fa-calendar-days', 'desc' => 'Manage company holiday calendar'],
            'attendance'         => ['label' => 'Daily Attendance', 'icon' => 'fa-calendar-check', 'desc' => 'View attendance logs and perform manual time corrections'],
            'leaves'             => ['label' => 'Leave Management', 'icon' => 'fa-scale-balanced', 'desc' => 'Approve leave requests and allocate employee leave balances'],
            'payroll'            => ['label' => 'Payroll & Compensation', 'icon' => 'fa-file-invoice-dollar', 'desc' => 'Configure salary structures, allowances, and generate payslips'],
            'reports'            => ['label' => 'Analytics & Reports', 'icon' => 'fa-chart-pie', 'desc' => 'Access standardized reporting and workforce analytics'],
            'audit_logs'         => ['label' => 'System Audit Logs', 'icon' => 'fa-clipboard-list', 'desc' => 'Track all actions, edits, approvals, and deletions across HR and Managers'],
        ];
    }

    public function index()
    {
        $admins = Admin::with(['department', 'employee.department'])
            ->where('role_type', '!=', 'Super Admin')
            ->latest()
            ->get();

        $departments = Department::where('is_active', true)->orderBy('dept_name')->get();
        $modules = self::availableModules();

        $excludedEmpIds = Admin::where(function ($q) {
            $q->where('role_type', 'Super Admin')
                ->orWhere('id', Auth::guard('admin')->id());
        })
            ->whereNotNull('employee_id')
            ->pluck('employee_id')
            ->toArray();

        $employees = Employee::with(['department', 'designation'])
            ->where('is_active', true)
            ->when(!empty($excludedEmpIds), fn($q) => $q->whereNotIn('id', $excludedEmpIds))
            ->orderBy('emp_name')
            ->get();

        $linkedEmployeeMap = Admin::whereNotNull('employee_id')
            ->pluck('id', 'employee_id')
            ->toArray();

        return view('admin.roles', compact('admins', 'departments', 'modules', 'employees', 'linkedEmployeeMap'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'             => 'required|string|max:255',
            'email'            => 'required|email|unique:admins,email',
            'password'         => 'required|string|min:8',
            'role_type'        => 'required|in:HR,Manager,Sub-Admin,Custom',
            'custom_role_name' => 'nullable|required_if:role_type,Custom|string|max:100',
            'department_id'    => 'nullable|exists:departments,id',
            'employee_id'      => 'nullable|exists:employees,id|unique:admins,employee_id',
            'access_scope'     => 'required|in:all,team_only',
            'permissions'      => 'nullable|array',
        ]);

        if ($request->access_scope === 'team_only' && empty($request->employee_id)) {
            return back()
                ->withErrors(['employee_id' => 'A linked Employee profile is required when Data Access Scope is set to Reporting Team Only.'])
                ->withInput();
        }

        if ($request->access_scope === 'team_only' && $request->filled('employee_id')) {
            $linkedEmp = Employee::find($request->employee_id);
            if ($linkedEmp && !$linkedEmp->canHaveTeamMembers()) {
                return back()
                    ->withErrors(['employee_id' => 'This employee currently reports to another manager and cannot be set as a Team-Only Reporting Manager.'])
                    ->withInput();
            }
        }

        Admin::create([
            'employee_id'      => $request->employee_id ?: null,
            'name'             => $request->name,
            'email'            => $request->email,
            'password'         => Hash::make($request->password),
            'role_type'        => $request->role_type,
            'custom_role_name' => $request->role_type === 'Custom' ? $request->custom_role_name : null,
            'department_id'    => $request->department_id ?: null,
            'access_scope'     => $request->access_scope,
            'permissions'      => $request->permissions ?? [],
            'is_active'        => true,
        ]);

        return back()->with('success', 'Role account created successfully!');
    }

    public function update(Request $request, Admin $admin)
    {
        if ($admin->role_type === 'Super Admin') {
            return back()->with('error', 'Super Admin accounts cannot be modified from this page.');
        }

        $request->validate([
            'name'             => 'required|string|max:255',
            'email'            => 'required|email|unique:admins,email,' . $admin->id,
            'password'         => 'nullable|string|min:8',
            'role_type'        => 'required|in:HR,Manager,Sub-Admin,Custom',
            'custom_role_name' => 'nullable|required_if:role_type,Custom|string|max:100',
            'department_id'    => 'nullable|exists:departments,id',
            'employee_id'      => 'nullable|exists:employees,id|unique:admins,employee_id,' . $admin->id,
            'access_scope'     => 'required|in:all,team_only',
            'permissions'      => 'nullable|array',
        ]);

        if ($request->access_scope === 'team_only' && empty($request->employee_id)) {
            return back()
                ->withErrors(['employee_id' => 'A linked Employee profile is required when Data Access Scope is set to Reporting Team Only.'])
                ->withInput();
        }

        if ($request->access_scope === 'team_only' && $request->filled('employee_id')) {
            $linkedEmp = Employee::find($request->employee_id);
            if ($linkedEmp && !$linkedEmp->canHaveTeamMembers()) {
                return back()
                    ->withErrors(['employee_id' => 'This employee currently reports to another manager and cannot be set as a Team-Only Reporting Manager.'])
                    ->withInput();
            }
        }

        $data = [
            'employee_id'      => $request->employee_id ?: null,
            'name'             => $request->name,
            'email'            => $request->email,
            'role_type'        => $request->role_type,
            'custom_role_name' => $request->role_type === 'Custom' ? $request->custom_role_name : null,
            'department_id'    => $request->department_id ?: null,
            'access_scope'     => $request->access_scope,
            'permissions'      => $request->permissions ?? [],
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $admin->update($data);

        return back()->with('success', 'Role account updated successfully!');
    }

    public function toggleStatus(Admin $admin)
    {
        if ($admin->role_type === 'Super Admin' || $admin->id === Auth::guard('admin')->id()) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot deactivate a Super Admin account.'
            ], 403);
        }

        $admin->is_active = !$admin->is_active;
        $admin->save();

        return response()->json([
            'success'   => true,
            'is_active' => $admin->is_active,
            'message'   => 'Account status updated successfully!'
        ]);
    }

    public function destroy(Admin $admin)
    {
        if ($admin->role_type === 'Super Admin' || $admin->id === Auth::guard('admin')->id()) {
            return back()->with('error', 'You cannot delete a Super Admin.');
        }

        $admin->delete();

        return back()->with('success', 'Administrative account removed.');
    }
}
