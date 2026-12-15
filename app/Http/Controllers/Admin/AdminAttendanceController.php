<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Admin;
use App\Services\CsvExportService;

class AdminAttendanceController extends Controller
{
    public function index(Request $request, CsvExportService $csvExport)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $query = Attendance::with(['employee.department', 'employee.designation', 'shift']);

        $admin->applyEmployeeScope($query, 'employee_id');

        $defaultDate = Carbon::today()->format('Y-m-d');
        $fromDate = $request->input('from_date', $defaultDate);
        $toDate = $request->input('to_date', $defaultDate);

        $query->whereDate('attendance_date', '>=', $fromDate)
            ->whereDate('attendance_date', '<=', $toDate);

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('department_id')) {
            $query->whereHas('employee', function ($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $statsQuery = clone $query;
        $stats = [
            'total'   => (clone $statsQuery)->count(),
            'present' => (clone $statsQuery)->where('status', 'Present')->count(),
            'late'    => (clone $statsQuery)->whereIn('status', ['Late', 'Half Day'])->count(),
            'absent'  => (clone $statsQuery)->where('status', 'Absent')->count(),
            'leave'   => (clone $statsQuery)->where('status', 'Leave')->count(),
        ];

        if ($request->query('export') === 'csv') {
            $exportRows = (clone $query)
                ->orderBy('attendance_date', 'desc')
                ->orderBy('check_in_time', 'asc')
                ->get();

            return $csvExport->download(
                "attendance_history_{$fromDate}_to_{$toDate}.csv",
                [
                    'Date',
                    'Employee ID',
                    'Employee Name',
                    'Department',
                    'Designation',
                    'Shift',
                    'Check In',
                    'Check Out',
                    'Break Mins',
                    'Working Hours',
                    'Late Mins',
                    'Early Logout Mins',
                    'Status',
                    'Check-In IP',
                    'Check-In Location',
                    'Check-Out IP',
                    'Check-Out Location',
                ],
                $exportRows->map(fn($att) => [
                    $att->attendance_date->format('Y-m-d'),
                    $att->employee->emp_id ?? 'N/A',
                    $att->employee->emp_name ?? 'N/A',
                    $att->employee->department->dept_name ?? 'N/A',
                    $att->employee->designation->designation_name ?? 'N/A',
                    $att->shift->shift_name ?? 'N/A',
                    $att->check_in_time ? $att->check_in_time->format('h:i A') : '--',
                    $att->check_out_time ? $att->check_out_time->format('h:i A') : '--',
                    (int) ($att->total_break_minutes ?? 0),
                    (float) $att->working_hours,
                    (int) ($att->late_minutes ?? 0),
                    (int) ($att->early_logout_minutes ?? 0),
                    $att->status,
                    CsvExportService::asText($att->check_in_ip ?? ''),
                    $att->check_in_location ?? '',
                    CsvExportService::asText($att->check_out_ip ?? ''),
                    $att->check_out_location ?? '',
                ])
            );
        }

        $attendances = $query->orderBy('attendance_date', 'desc')
            ->orderBy('check_in_time', 'asc')
            ->paginate(50)
            ->withQueryString();

        $departments = Department::where('is_active', true)->get();

        $employeesQuery = Employee::where('is_active', true)->orderBy('emp_name');
        $admin->applyEmployeeScope($employeesQuery, 'id');
        $employees = $employeesQuery->get();

        return view('admin.attendance-history', compact('attendances', 'stats', 'departments', 'employees', 'fromDate', 'toDate'));
    }

    public function store(Request $request, Employee $employee)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        if (!$admin->canAccessEmployee($employee->id)) {
            return back()->with('error', 'Access Denied: You can only manage attendance for your reporting team.');
        }

        if ($admin->isSelfEmployee($employee->id)) {
            return back()->with('error', 'Action Denied: You cannot manually mark or modify your own attendance.');
        }

        $request->validate([
            'attendance_date' => 'required|date',
            'check_in'        => 'nullable|date_format:H:i',
            'check_out'       => 'nullable|date_format:H:i',
        ]);

        $date = Carbon::parse($request->attendance_date)->format('Y-m-d');

        if (Attendance::where('employee_id', $employee->id)->where('attendance_date', $date)->exists()) {
            return back()->with('error', 'An attendance record already exists for this date.');
        }

        $checkInTime  = $request->check_in ? Carbon::parse($date . ' ' . $request->check_in) : null;
        $checkOutTime = $request->check_out ? Carbon::parse($date . ' ' . $request->check_out) : null;

        $shift = $employee->shift;
        $lateMinutes = 0;
        $earlyLogoutMinutes = 0;
        $workingHours = 0;
        $status = 'Absent';

        if ($checkInTime && $shift) {
            $shiftStart = Carbon::parse($date . ' ' . $shift->start_time);
            $lateThreshold = $shiftStart->copy()->addMinutes($shift->grace_period);

            if ($checkInTime->greaterThan($lateThreshold)) {
                $status = 'Late';
                $lateMinutes = $shiftStart->diffInMinutes($checkInTime);
            } else {
                $status = 'Present';
            }
        }

        if ($checkInTime && $checkOutTime) {
            $grossMinutes = $checkInTime->diffInMinutes($checkOutTime);
            $workingHours = round($grossMinutes / 60, 2);

            if ($shift) {
                $shiftEnd = Carbon::parse($date . ' ' . $shift->end_time);
                if ($checkOutTime->lessThan($shiftEnd)) {
                    $earlyLogoutMinutes = $checkOutTime->diffInMinutes($shiftEnd);
                }

                $fullDayHours = (float) ($shift->working_hours ?? 8);
                $halfDayHours = (float) ($shift->half_day_hours ?? 4);

                if ($workingHours < $fullDayHours) {
                    if ($workingHours >= $halfDayHours) {
                        $status = 'Half Day';
                    } else {
                        $status = 'Absent';
                    }
                }
            }
        }

        Attendance::create([
            'employee_id'          => $employee->id,
            'attendance_date'      => $date,
            'check_in_time'        => $checkInTime,
            'check_out_time'       => $checkOutTime,
            'shift_id'             => $employee->shift_id,
            'working_hours'        => $workingHours,
            'late_minutes'         => $lateMinutes,
            'early_logout_minutes' => $earlyLogoutMinutes,
            'status'               => $status,
        ]);

        return back()->with('success', "Attendance record created as {$status} ({$workingHours} hrs)!");
    }

    public function updateTime(Request $request, Attendance $attendance)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        if (!$admin->canAccessEmployee($attendance->employee_id)) {
            return back()->with('error', 'Access Denied: You can only update attendance for your reporting team.');
        }

        if ($admin->isSelfEmployee($attendance->employee_id)) {
            return back()->with('error', 'Action Denied: You cannot modify your own attendance record.');
        }

        $request->validate([
            'check_in'  => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i',
        ]);

        $date = $attendance->attendance_date->format('Y-m-d');
        $checkInTime  = $request->check_in ? Carbon::parse($date . ' ' . $request->check_in) : null;
        $checkOutTime = $request->check_out ? Carbon::parse($date . ' ' . $request->check_out) : null;

        $shift = $attendance->shift ?? $attendance->employee->shift;
        $lateMinutes = 0;
        $earlyLogoutMinutes = 0;
        $workingHours = 0;
        $status = $attendance->status;

        if ($checkInTime && $shift) {
            $shiftStart = Carbon::parse($date . ' ' . $shift->start_time);
            $lateThreshold = $shiftStart->copy()->addMinutes($shift->grace_period);

            if ($checkInTime->greaterThan($lateThreshold)) {
                $status = 'Late';
                $lateMinutes = $shiftStart->diffInMinutes($checkInTime);
            } else {
                $status = 'Present';
            }
        } elseif (!$checkInTime) {
            $status = 'Absent';
        }

        if ($checkInTime && $checkOutTime) {
            $totalBreak = (int) ($attendance->total_break_minutes ?? 0);
            $grossMinutes = $checkInTime->diffInMinutes($checkOutTime);
            $netMinutes = max(0, $grossMinutes - $totalBreak);
            $workingHours = round($netMinutes / 60, 2);

            if ($shift) {
                $shiftEnd = Carbon::parse($date . ' ' . $shift->end_time);
                if ($checkOutTime->lessThan($shiftEnd)) {
                    $earlyLogoutMinutes = $checkOutTime->diffInMinutes($shiftEnd);
                }

                $fullDayHours = (float) ($shift->working_hours ?? 8);
                $halfDayHours = (float) ($shift->half_day_hours ?? 4);

                if ($workingHours < $fullDayHours) {
                    if ($workingHours >= $halfDayHours) {
                        $status = 'Half Day';
                    } else {
                        $status = 'Absent';
                    }
                }
            }
        }

        $attendance->update([
            'check_in_time'        => $checkInTime,
            'check_out_time'       => $checkOutTime,
            'late_minutes'         => $lateMinutes,
            'early_logout_minutes' => $earlyLogoutMinutes,
            'working_hours'        => $workingHours,
            'status'               => $status,
        ]);

        return back()->with('success', "Attendance updated! Status set to {$status} ({$workingHours} hrs).");
    }
}
