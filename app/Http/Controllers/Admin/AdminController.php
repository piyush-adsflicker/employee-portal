<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\ExpenseClaim;
use App\Models\HrLetterRequest;
use App\Models\LeaveRequest;
use App\Models\TravelRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function dashboard()
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $today = Carbon::today()->format('Y-m-d');

        $empQuery = Employee::where('is_active', true);
        $attQuery = Attendance::where('attendance_date', $today);

        if ($admin->isTeamScoped()) {
            $admin->applyEmployeeScope($empQuery, 'id');
            $admin->applyEmployeeScope($attQuery, 'employee_id');
        } elseif ($admin->role_type === 'Manager' && $admin->department_id) {
            $empQuery->where('department_id', $admin->department_id);
            $attQuery->whereHas('employee', function ($q) use ($admin) {
                $q->where('department_id', $admin->department_id);
            });
        }

        $totalEmployees = (clone $empQuery)->count();
        $presentToday   = (clone $attQuery)->whereIn('status', ['Present', 'Late', 'Half Day'])->count();
        $absentToday    = (clone $attQuery)->where('status', 'Absent')->count();
        $onLeaveToday   = (clone $attQuery)->where('status', 'Leave')->count();

        $recentCheckins = (clone $attQuery)->with(['employee.designation'])
            ->whereNotNull('check_in_time')
            ->orderBy('check_in_time', 'desc')
            ->take(5)
            ->get();

        $roleData = [];

        if ($admin->isTeamScoped() || $admin->role_type === 'Manager') {
            $leaveQuery = LeaveRequest::where('status', 'Pending');
            $travelQuery = TravelRequest::where('status', 'Pending');
            $teamQuery = Employee::where('is_active', true)->orderBy('emp_name');

            if ($admin->isTeamScoped()) {
                $admin->applyEmployeeScope($leaveQuery, 'employee_id');
                $admin->applyEmployeeScope($travelQuery, 'employee_id');
                $admin->applyEmployeeScope($teamQuery, 'id');
            } elseif ($admin->department_id) {
                $deptId = $admin->department_id;
                $leaveQuery->whereHas('employee', fn($q) => $q->where('department_id', $deptId));
                $travelQuery->whereHas('employee', fn($q) => $q->where('department_id', $deptId));
                $teamQuery->where('department_id', $deptId);
            }

            $roleData['pending_leaves'] = $leaveQuery->count();
            $roleData['pending_travel'] = $travelQuery->count();
            $roleData['my_team']        = $teamQuery->take(6)->get();
        } elseif ($admin->role_type === 'HR') {
            $roleData['pending_leaves']  = LeaveRequest::where('status', 'Pending')->count();
            $roleData['pending_letters'] = HrLetterRequest::where('status', 'Pending')->count();
            $roleData['new_hires']       = Employee::whereMonth('joining_date', Carbon::now()->month)->count();
        } else {
            $roleData['departments']      = Department::count();
            $roleData['pending_expenses'] = ExpenseClaim::where('status', 'Pending')->sum('amount');
            $roleData['active_admins']    = Admin::where('is_active', true)->count();
        }

        return view('admin.dashboard', compact(
            'admin',
            'today',
            'totalEmployees',
            'presentToday',
            'absentToday',
            'onLeaveToday',
            'recentCheckins',
            'roleData'
        ));
    }

    public function profile()
    {
        $admin = Auth::guard('admin')->user();
        return view('admin.profile', compact('admin'));
    }

    public function updateProfile(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $rules = [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:admins,email,' . $admin->id,
            'password' => 'nullable|string|min:8|confirmed',
        ];

        if ($admin->role_type === 'Super Admin') {
            $rules['company_name'] = 'nullable|string|max:255';
            $rules['company_logo'] = 'nullable|image|mimes:jpeg,png,jpg,svg,webp|max:2048';
        }

        $request->validate($rules);

        $admin->name = $request->name;
        $admin->email = $request->email;

        if ($request->filled('password')) {
            $admin->password = Hash::make($request->password);
        }

        if ($admin->role_type === 'Super Admin') {
            $admin->company_name = $request->company_name;

            if ($request->hasFile('company_logo')) {
                $uploadPath = public_path('uploads/company');
                if (!File::exists($uploadPath)) {
                    File::makeDirectory($uploadPath, 0755, true);
                }

                if ($admin->company_logo && File::exists(public_path($admin->company_logo))) {
                    File::delete(public_path($admin->company_logo));
                }

                $file = $request->file('company_logo');
                $filename = 'logo_' . time() . '.' . $file->getClientOriginalExtension();
                $file->move($uploadPath, $filename);
                $admin->company_logo = 'uploads/company/' . $filename;
            }
        }

        $admin->save();

        return back()->with('success', 'Profile updated successfully!');
    }
}