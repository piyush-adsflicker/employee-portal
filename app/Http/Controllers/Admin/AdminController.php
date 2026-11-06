<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Shift;
use App\Models\LeaveRequest;
use App\Models\HrLetterRequest;
use App\Models\ExpenseClaim;
use App\Models\TravelRequest;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function dashboard()
    {
        $admin = Auth::guard('admin')->user();
        $today = Carbon::today()->format('Y-m-d');

        $empQuery = Employee::where('is_active', true);
        $attQuery = Attendance::where('attendance_date', $today);

        // --- If Manager: Scope Everything to their Department ---
        if ($admin->role_type === 'Manager' && $admin->department_id) {
            $empQuery->where('department_id', $admin->department_id);
            $attQuery->whereHas('employee', function ($q) use ($admin) {
                $q->where('department_id', $admin->department_id);
            });
        }

        // --- 1. Universal Top Stat Cards ---
        $totalEmployees = (clone $empQuery)->count();
        $presentToday   = (clone $attQuery)->whereIn('status', ['Present', 'Late', 'Half Day'])->count();
        $absentToday    = (clone $attQuery)->where('status', 'Absent')->count();
        $onLeaveToday   = (clone $attQuery)->where('status', 'Leave')->count();

        // --- 2. Real-time Activity (Check-ins) ---
        $recentCheckins = (clone $attQuery)->with(['employee.designation'])
            ->whereNotNull('check_in_time')
            ->orderBy('check_in_time', 'desc')
            ->take(5)
            ->get();

        // --- 3. Role-Specific Data ---
        $roleData = [];

        if ($admin->role_type === 'Super Admin' || $admin->role_type === 'Custom') {
            // CEO / Admin Stats
            $roleData['departments'] = Department::count();
            $roleData['pending_expenses'] = ExpenseClaim::where('status', 'Pending')->sum('amount');
            $roleData['active_admins'] = Admin::where('is_active', true)->count();
        } elseif ($admin->role_type === 'HR') {
            // HR Stats
            $roleData['pending_leaves'] = LeaveRequest::where('status', 'Pending')->count();
            $roleData['pending_letters'] = HrLetterRequest::where('status', 'Pending')->count();
            $roleData['new_hires'] = Employee::whereMonth('joining_date', Carbon::now()->month)->count();
        } elseif ($admin->role_type === 'Manager') {
            // Manager Stats
            $deptId = $admin->department_id;

            $roleData['pending_leaves'] = LeaveRequest::where('status', 'Pending')
                ->whereHas('employee', function ($q) use ($deptId) {
                    $q->where('department_id', $deptId);
                })->count();

            $roleData['pending_travel'] = TravelRequest::where('status', 'Pending')
                ->whereHas('employee', function ($q) use ($deptId) {
                    $q->where('department_id', $deptId);
                })->count();

            $roleData['my_team'] = Employee::where('department_id', $deptId)->where('is_active', true)->take(4)->get();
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
        $admin = Auth::guard('admin')->user();

        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:admins,email,' . $admin->id,
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $admin->name = $request->name;
        $admin->email = $request->email;

        if ($request->filled('password')) {
            $admin->password = Hash::make($request->password);
        }

        $admin->save();

        return back()->with('success', 'Profile updated successfully!');
    }
}