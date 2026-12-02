<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Payslip;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use Carbon\Carbon;

class PayrollService
{
    public function generateMonthlyPayroll(int $month, int $year): array
    {
        $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $endOfMonth   = $startOfMonth->copy()->endOfMonth()->startOfDay();
        $totalDaysInMonth = $startOfMonth->daysInMonth;

        // Fetch all active holidays for this month once (keyed by Y-m-d)
        $holidays = Holiday::where('is_active', true)
            ->whereBetween('date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
            ->pluck('date')
            ->map(fn($d) => Carbon::parse($d)->format('Y-m-d'))
            ->flip();

        $employees = Employee::with(['salaryStructure', 'shift'])->where('is_active', true)->get();

        $generatedCount = 0;
        $alreadyGeneratedCount = 0;
        $errors = [];

        foreach ($employees as $employee) {
            if (!$employee->salaryStructure) {
                $errors[] = "{$employee->emp_name} skipped (No Salary Structure).";
                continue;
            }

            $exists = Payslip::where('employee_id', $employee->id)
                ->where('month', $month)
                ->where('year', $year)
                ->exists();

            if ($exists) {
                $alreadyGeneratedCount++;
                continue;
            }

            // Fetch employee's attendance records for this month keyed by 'Y-m-d'
            $attendances = Attendance::with('shift')
                ->where('employee_id', $employee->id)
                ->whereBetween('attendance_date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                ->get()
                ->keyBy(fn($item) => $item->attendance_date->format('Y-m-d'));

            // Fetch employee's approved leaves overlapping this month
            $approvedLeaves = LeaveRequest::where('employee_id', $employee->id)
                ->where('status', 'Approved')
                ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                    $q->whereBetween('start_date', [$startOfMonth, $endOfMonth])
                        ->orWhereBetween('end_date', [$startOfMonth, $endOfMonth])
                        ->orWhere(function ($sub) use ($startOfMonth, $endOfMonth) {
                            $sub->where('start_date', '<=', $startOfMonth)
                                ->where('end_date', '>=', $endOfMonth);
                        });
                })
                ->get();

            $joiningDate = $employee->joining_date ? Carbon::parse($employee->joining_date)->startOfDay() : null;
            $exitDate    = $employee->exit_date ? Carbon::parse($employee->exit_date)->startOfDay() : null;

            // If employee has attendance logs before their profile joining_date, anchor joiningDate to their first attendance
            if ($attendances->isNotEmpty()) {
                $firstAttDate = Carbon::parse($attendances->keys()->sort()->first())->startOfDay();
                if ($joiningDate && $firstAttDate->lt($joiningDate)) {
                    $joiningDate = $firstAttDate;
                }
            }

            $paidDays = 0.0;
            $lopDays  = 0.0;

            $currentDate = $startOfMonth->copy();
            while ($currentDate->lte($endOfMonth)) {
                $dateStr = $currentDate->format('Y-m-d');

                // 1. Check Explicit Attendance Row FIRST (so actual logged work is never ignored)
                if ($attendances->has($dateStr)) {
                    $att       = $attendances[$dateStr];
                    $attStatus = $att->status;
                    $shift     = $att->shift ?? $employee->shift;

                    // Auto-correct status if check_out exists and working_hours is less than full shift
                    if ($att->check_out_time && $shift && in_array($attStatus, ['Present', 'Late'])) {
                        $fullHrs = (float) ($shift->working_hours ?? 8);
                        $halfHrs = (float) ($shift->half_day_hours ?? 4);
                        $worked  = (float) $att->working_hours;

                        if ($worked < $fullHrs) {
                            $attStatus = ($worked >= $halfHrs) ? 'Half Day' : 'Absent';
                            // Also sync the corrected status back to the database row
                            if ($att->status !== $attStatus) {
                                $att->update(['status' => $attStatus]);
                            }
                        }
                    }

                    if (in_array($attStatus, ['Present', 'Late', 'Leave'])) {
                        $paidDays += 1.0;
                    } elseif ($attStatus === 'Half Day') {
                        $paidDays += 0.5;
                        $lopDays  += 0.5;
                    } else {
                        $lopDays += 1.0;
                    }

                    $currentDate->addDay();
                    continue;
                }

                // 2. Check if date is before employee joined or after employee exited
                if (($joiningDate && $currentDate->lt($joiningDate)) || ($exitDate && $currentDate->gt($exitDate))) {
                    $lopDays += 1.0;
                    $currentDate->addDay();
                    continue;
                }

                // 3. Approved Leave Request
                $isOnApprovedLeave = $approvedLeaves->contains(function ($leave) use ($currentDate) {
                    return $currentDate->between(
                        Carbon::parse($leave->start_date)->startOfDay(),
                        Carbon::parse($leave->end_date)->startOfDay()
                    );
                });

                if ($isOnApprovedLeave) {
                    $paidDays += 1.0;
                    $currentDate->addDay();
                    continue;
                }

                // 4. Sunday or Active Company Holiday (Paid if employee was active on this date)
                if ($currentDate->isSunday() || $holidays->has($dateStr)) {
                    $paidDays += 1.0;
                    $currentDate->addDay();
                    continue;
                }

                // 5. Working day with no attendance & no leave -> LOP
                $lopDays += 1.0;
                $currentDate->addDay();
            }

            $prorationRatio = $totalDaysInMonth > 0 ? ($paidDays / $totalDaysInMonth) : 0;

            $struct = $employee->salaryStructure;
            $earnings = [
                'Basic Pay'         => round($struct->basic_pay * $prorationRatio, 2),
                'HRA'               => round($struct->hra * $prorationRatio, 2),
                'Conveyance'        => round($struct->conveyance * $prorationRatio, 2),
                'Medical Allowance' => round($struct->medical_allowance * $prorationRatio, 2),
                'Special Allowance' => round($struct->special_allowance * $prorationRatio, 2),
            ];
            $grossEarnings = round(array_sum($earnings), 2);

            $deductions = [
                'PF Deduction'  => round($struct->pf_deduction * $prorationRatio, 2),
                'ESI Deduction' => round($struct->esi_deduction * $prorationRatio, 2),
                'Tax / TDS'     => $paidDays > 0 ? round($struct->tax_deduction * $prorationRatio, 2) : 0,
            ];
            $totalDeductions = round(array_sum($deductions), 2);
            $netPay          = max(0, round($grossEarnings - $totalDeductions, 2));

            Payslip::create([
                'employee_id'      => $employee->id,
                'month'            => $month,
                'year'             => $year,
                'total_days'       => $totalDaysInMonth,
                'paid_days'        => $paidDays,
                'lop_days'         => $lopDays,
                'earnings'         => $earnings,
                'deductions'       => $deductions,
                'gross_earnings'   => $grossEarnings,
                'total_deductions' => $totalDeductions,
                'net_pay'          => $netPay,
                'status'           => 'Generated',
            ]);

            $generatedCount++;
        }

        return [
            'success'           => true,
            'count'             => $generatedCount,
            'already_generated' => $alreadyGeneratedCount,
            'errors'            => $errors,
        ];
    }
}
