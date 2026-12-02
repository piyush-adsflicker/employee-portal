<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\Holiday;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Carbon\Carbon;

class LeaveController extends Controller
{
    public function index()
    {
        $employee = Auth::user();

        $leaveBalances = LeaveBalance::with('leaveType')
            ->where('employee_id', $employee->id)
            ->get();

        $availableLeaveTypes = $leaveBalances->pluck('leaveType')->filter(function ($type) {
            return $type && $type->is_active;
        });

        $leaveRequests = LeaveRequest::with('leaveType')
            ->where('employee_id', $employee->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('employee.leave', compact('leaveBalances', 'availableLeaveTypes', 'leaveRequests'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'duration_type' => 'required|in:Full Day,First Half,Second Half',
            'start_date'    => 'required|date|after_or_equal:today',
            'end_date'      => 'required|date|after_or_equal:start_date',
            'reason'        => 'required|string|max:500',
            'attachment'    => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $employee   = Auth::user();
        $employeeId = $employee->id;
        $startDate  = Carbon::parse($request->start_date);
        $endDate    = Carbon::parse($request->end_date);
        $isHalfDay  = in_array($request->duration_type, ['First Half', 'Second Half']);

        // Half-day leave must be for a single date
        if ($isHalfDay && !$startDate->isSameDay($endDate)) {
            return back()->with('error', 'Half-day leave can only be applied for a single date (Start Date and End Date must be the same).')->withInput();
        }

        // Check for overlapping Pending or Approved leaves
        $hasOverlap = LeaveRequest::where('employee_id', $employeeId)
            ->whereIn('status', ['Pending', 'Approved'])
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereBetween('start_date', [$startDate, $endDate])
                    ->orWhereBetween('end_date', [$startDate, $endDate])
                    ->orWhere(function ($q) use ($startDate, $endDate) {
                        $q->where('start_date', '<=', $startDate)
                            ->where('end_date', '>=', $endDate);
                    });
            })->exists();

        if ($hasOverlap) {
            return back()->with('error', 'You already have a Pending or Approved leave request that overlaps with these dates.')->withInput();
        }

        // Calculate actual working days (excluding Sundays and Holidays)
        $workingDays = 0;
        $currentDate = clone $startDate;

        while ($currentDate->lte($endDate)) {
            if (!$currentDate->isSunday()) {
                $isHoliday = Holiday::where('date', $currentDate->format('Y-m-d'))->where('is_active', true)->exists();
                if (!$isHoliday) {
                    $workingDays++;
                }
            }
            $currentDate->addDay();
        }

        if ($workingDays === 0) {
            return back()->with('error', 'The selected dates fall entirely on weekends or holidays. No leave request is needed.')->withInput();
        }

        $daysRequested = $isHalfDay ? 0.5 : (float) $workingDays;

        // Validate against employee's current balance
        $balanceRecord = LeaveBalance::where('employee_id', $employeeId)
            ->where('leave_type_id', $request->leave_type_id)
            ->first();

        if (!$balanceRecord || (float) $balanceRecord->balance < $daysRequested) {
            $available = $balanceRecord ? (float) $balanceRecord->balance : 0;
            return back()->with('error', "Insufficient leave balance. You are requesting {$daysRequested} day(s), but you only have {$available} day(s) available.")->withInput();
        }

        // Handle optional attachment upload
        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $uploadPath = public_path('uploads/leaves');
            if (!File::exists($uploadPath)) {
                File::makeDirectory($uploadPath, 0755, true);
            }
            $file = $request->file('attachment');
            $filename = $employee->emp_id . '_leave_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $attachmentPath = 'uploads/leaves/' . $filename;
        }

        LeaveRequest::create([
            'employee_id'     => $employeeId,
            'leave_type_id'   => $request->leave_type_id,
            'start_date'      => $startDate,
            'end_date'        => $endDate,
            'duration_type'   => $request->duration_type,
            'days'            => $daysRequested,
            'reason'          => $request->reason,
            'attachment_path' => $attachmentPath,
            'status'          => 'Pending',
        ]);

        return back()->with('success', "Leave request for {$daysRequested} day(s) ({$request->duration_type}) submitted successfully!");
    }
}