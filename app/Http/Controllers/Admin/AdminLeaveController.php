<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveAdjustment;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminLeaveController extends Controller
{
    public function manageLeaves()
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $leaveTypes = LeaveType::orderBy('name')->get();

        $employeesQuery = Employee::with(['department', 'designation', 'leaveBalances.leaveType'])
            ->where('is_active', true)
            ->orderBy('emp_name');
        $admin->applyEmployeeScope($employeesQuery, 'id');
        $employees = $employeesQuery->get();

        $adjustmentsQuery = LeaveAdjustment::with(['employee', 'leaveType', 'admin'])
            ->latest()
            ->take(20);
        $admin->applyEmployeeScope($adjustmentsQuery, 'employee_id');
        $recentAdjustments = $adjustmentsQuery->get();

        return view('admin.leaves.manage', compact('leaveTypes', 'employees', 'recentAdjustments'));
    }

    public function leaveRequests()
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $pendingQuery = LeaveRequest::with(['employee.department', 'leaveType'])
            ->where('status', 'Pending')
            ->orderBy('created_at', 'desc');
        $admin->applyEmployeeScope($pendingQuery, 'employee_id');
        $pendingRequests = $pendingQuery->get();

        $historyQuery = LeaveRequest::with(['employee.department', 'leaveType'])
            ->whereIn('status', ['Approved', 'Rejected'])
            ->orderBy('updated_at', 'desc')
            ->limit(50);
        $admin->applyEmployeeScope($historyQuery, 'employee_id');
        $historyRequests = $historyQuery->get();

        return view('admin.leaves.requests', compact('pendingRequests', 'historyRequests'));
    }

    public function storeType(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        if ($admin->isTeamScoped()) {
            return back()->with('error', 'Access Denied: Only organization-wide HR/Admins can create global leave policies.');
        }

        $request->validate([
            'name'         => 'required|string|max:100|unique:leave_types,name',
            'default_days' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            $type = LeaveType::create([
                'name'         => $request->name,
                'default_days' => $request->default_days,
                'is_active'    => true,
            ]);

            $confirmedEmployees = Employee::where('is_active', true)
                ->where('employment_type', 'Full-Time')
                ->get();

            foreach ($confirmedEmployees as $emp) {
                LeaveBalance::firstOrCreate(
                    ['employee_id' => $emp->id, 'leave_type_id' => $type->id],
                    ['balance' => $type->default_days]
                );

                LeaveAdjustment::create([
                    'employee_id'      => $emp->id,
                    'leave_type_id'    => $type->id,
                    'admin_id'         => Auth::guard('admin')->id(),
                    'adjustment_type'  => 'Initial Allocation',
                    'days'             => $type->default_days,
                    'previous_balance' => 0,
                    'new_balance'      => $type->default_days,
                    'reason'           => "New leave policy '{$type->name}' created and auto-allocated.",
                ]);
            }
        });

        return back()->with('success', 'Leave Type created and allocated to confirmed employees!');
    }

    public function updateType(Request $request, LeaveType $leaveType)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        if ($admin->isTeamScoped()) {
            return back()->with('error', 'Access Denied: Only organization-wide HR/Admins can modify global leave policies.');
        }

        $request->validate([
            'name'         => 'required|string|max:100|unique:leave_types,name,' . $leaveType->id,
            'default_days' => 'required|numeric|min:0',
            'is_active'    => 'required|boolean',
        ]);

        $oldDefault = (float) $leaveType->default_days;
        $newDefault = (float) $request->default_days;
        $diff       = $newDefault - $oldDefault;

        DB::transaction(function () use ($request, $leaveType, $oldDefault, $newDefault, $diff) {
            $leaveType->update([
                'name'         => $request->name,
                'default_days' => $newDefault,
                'is_active'    => $request->is_active,
            ]);

            if ($diff != 0) {
                $balances = LeaveBalance::where('leave_type_id', $leaveType->id)->get();

                foreach ($balances as $bal) {
                    $prev = (float) $bal->balance;
                    $updated = max(0, $prev + $diff);
                    $bal->update(['balance' => $updated]);

                    LeaveAdjustment::create([
                        'employee_id'      => $bal->employee_id,
                        'leave_type_id'    => $leaveType->id,
                        'admin_id'         => Auth::guard('admin')->id(),
                        'adjustment_type'  => 'Policy Sync',
                        'days'             => abs($diff),
                        'previous_balance' => $prev,
                        'new_balance'      => $updated,
                        'reason'           => "Global policy quota updated from {$oldDefault} to {$newDefault} days.",
                    ]);
                }
            }
        });

        $syncMsg = $diff != 0 ? " All employee balances were automatically adjusted by " . ($diff > 0 ? "+{$diff}" : $diff) . " days." : "";
        return back()->with('success', "Leave policy {$leaveType->name} updated!{$syncMsg}");
    }

    public function updateBalance(Request $request)
    {
        $request->validate([
            'employee_id'     => 'required|exists:employees,id',
            'leave_type_id'   => 'required|exists:leave_types,id',
            'adjustment_mode' => 'required|in:Credit,Debit,Set',
            'days'            => 'required|numeric|min:0',
            'reason'          => 'required|string|max:255',
        ]);

        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $targetEmployeeId = (int) $request->employee_id;

        if (!$admin->canAccessEmployee($targetEmployeeId)) {
            return back()->with('error', 'Access Denied: You can only adjust leave balances for your reporting team.');
        }

        if ($admin->isSelfEmployee($targetEmployeeId)) {
            return back()->with('error', 'Action Denied: You cannot adjust your own leave balance.');
        }

        $responseMessage = 'Leave balance adjusted and logged to audit history!';

        DB::transaction(function () use ($request, &$responseMessage) {
            $bal = LeaveBalance::firstOrCreate(
                ['employee_id' => $request->employee_id, 'leave_type_id' => $request->leave_type_id],
                ['balance' => 0]
            );

            $prev = (float) $bal->balance;
            $inputDays = (float) $request->days;

            if ($request->adjustment_mode === 'Credit') {
                $newBal = $prev + $inputDays;
                $adjType = 'Credit';
                $delta = $inputDays;
            } elseif ($request->adjustment_mode === 'Debit') {
                $newBal = max(0, $prev - $inputDays);
                $adjType = 'Debit';
                $delta = $inputDays;
            } else {
                $newBal = $inputDays;
                $adjType = $newBal >= $prev ? 'Credit' : 'Debit';
                $delta = abs($newBal - $prev);
            }

            if ($delta > 0) {
                $bal->update(['balance' => $newBal]);

                LeaveAdjustment::create([
                    'employee_id'      => $request->employee_id,
                    'leave_type_id'    => $request->leave_type_id,
                    'admin_id'         => Auth::guard('admin')->id(),
                    'adjustment_type'  => $adjType,
                    'days'             => $delta,
                    'previous_balance' => $prev,
                    'new_balance'      => $newBal,
                    'reason'           => $request->reason,
                ]);
            } else {
                $responseMessage = 'Balance was already set to ' . $newBal . '. No changes made.';
            }
        });

        return back()->with('success', $responseMessage);
    }

    public function updateRequestStatus(Request $request, LeaveRequest $leaveRequest)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        if (!$admin->canAccessEmployee($leaveRequest->employee_id)) {
            return back()->with('error', 'Access Denied: You can only process leave requests for your reporting team.');
        }

        if ($admin->isSelfEmployee($leaveRequest->employee_id)) {
            return back()->with('error', 'Action Denied: You cannot approve or reject your own leave request.');
        }

        $request->validate([
            'status'       => 'required|in:Approved,Rejected',
            'admin_remark' => 'nullable|string|max:500',
        ]);

        if ($leaveRequest->status !== 'Pending') {
            return back()->with('error', 'This leave request has already been processed.');
        }

        DB::transaction(function () use ($request, $leaveRequest) {
            $leaveRequest->status = $request->status;
            $leaveRequest->admin_remark = $request->admin_remark;
            $leaveRequest->save();

            if ($request->status === 'Approved') {
                $balance = LeaveBalance::where('employee_id', $leaveRequest->employee_id)
                    ->where('leave_type_id', $leaveRequest->leave_type_id)
                    ->first();

                if ($balance) {
                    $balance->balance = max(0, (float) $balance->balance - (float) $leaveRequest->days);
                    $balance->save();
                }

                $startDate   = Carbon::parse($leaveRequest->start_date);
                $endDate     = Carbon::parse($leaveRequest->end_date);
                $currentDate = clone $startDate;
                $employee    = $leaveRequest->employee;
                $isHalfDay   = in_array($leaveRequest->duration_type, ['First Half', 'Second Half']);

                while ($currentDate->lte($endDate)) {
                    $dateStr = $currentDate->format('Y-m-d');

                    if (!$currentDate->isSunday()) {
                        $isHoliday = Holiday::where('date', $dateStr)->where('is_active', true)->exists();
                        if (!$isHoliday) {
                            Attendance::updateOrCreate(
                                ['employee_id' => $employee->id, 'attendance_date' => $dateStr],
                                [
                                    'status'        => $isHalfDay ? 'Half Day' : 'Leave',
                                    'shift_id'      => $employee->shift_id,
                                    'working_hours' => 0,
                                    'late_minutes'  => 0,
                                ]
                            );
                        }
                    }
                    $currentDate->addDay();
                }
            }
        });

        return back()->with('success', 'Leave request has been ' . strtolower($request->status) . '.');
    }
}
