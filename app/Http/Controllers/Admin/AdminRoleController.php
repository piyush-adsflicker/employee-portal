<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Department;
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
        ];
    }

    public function index()
    {
        $admins = Admin::with('department')->latest()->get();
        $departments = Department::where('is_active', true)->orderBy('dept_name')->get();
        $modules = self::availableModules();

        return view('admin.roles', compact('admins', 'departments', 'modules'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'             => 'required|string|max:255',
            'email'            => 'required|email|max:255|unique:admins,email',
            'password'         => 'required|string|min:8',
            'role_type'        => 'required|in:Super Admin,HR,Manager,Sub-Admin,Custom',
            'custom_role_name' => 'required_if:role_type,Custom|nullable|string|max:100',
            'department_id'    => 'nullable|exists:departments,id',
            'permissions'      => 'nullable|array',
        ]);

        Admin::create([
            'name'             => $request->name,
            'email'            => $request->email,
            'password'         => Hash::make($request->password),
            'role_type'        => $request->role_type,
            'custom_role_name' => $request->role_type === 'Custom' ? $request->custom_role_name : null,
            'department_id'    => $request->department_id,
            'permissions'      => $request->role_type === 'Super Admin' ? array_keys(self::availableModules()) : ($request->permissions ?? []),
            'is_active'        => true,
        ]);

        return back()->with('success', 'Administrative role account created successfully!');
    }

    public function update(Request $request, Admin $admin)
    {
        $request->validate([
            'name'             => 'required|string|max:255',
            'email'            => 'required|email|max:255|unique:admins,email,' . $admin->id,
            'password'         => 'nullable|string|min:8',
            'role_type'        => 'required|in:Super Admin,HR,Manager,Sub-Admin,Custom',
            'custom_role_name' => 'required_if:role_type,Custom|nullable|string|max:100',
            'department_id'    => 'nullable|exists:departments,id',
            'permissions'      => 'nullable|array',
        ]);

        if ($admin->id === 1 && $request->role_type !== 'Super Admin') {
            return back()->with('error', 'The primary Super Admin role cannot be downgraded.');
        }

        $data = [
            'name'             => $request->name,
            'email'            => $request->email,
            'role_type'        => $request->role_type,
            'custom_role_name' => $request->role_type === 'Custom' ? $request->custom_role_name : null,
            'department_id'    => $request->department_id,
            'permissions'      => $request->role_type === 'Super Admin' ? array_keys(self::availableModules()) : ($request->permissions ?? []),
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $admin->update($data);

        return back()->with('success', 'Role and permissions updated successfully!');
    }

    public function toggleStatus(Admin $admin)
    {
        if ($admin->id === 1 || $admin->id === Auth::guard('admin')->id()) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot deactivate your own account or the primary Super Admin.'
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
        if ($admin->id === 1 || $admin->id === Auth::guard('admin')->id()) {
            return back()->with('error', 'You cannot delete your own account or the primary Super Admin.');
        }

        $admin->delete();

        return back()->with('success', 'Administrative account removed.');
    }
}