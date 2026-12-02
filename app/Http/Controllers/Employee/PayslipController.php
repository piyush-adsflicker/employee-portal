<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Payslip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PayslipController extends Controller
{
    public function index(Request $request)
    {
        $employee = Auth::user()->load(['department', 'designation']);

        $availableYears = Payslip::where('employee_id', $employee->id)
            ->select('year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year');

        $selectedYear = $request->filled('year') ? (int) $request->year : null;

        $query = Payslip::with(['employee.department', 'employee.designation'])
            ->where('employee_id', $employee->id)
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc');

        if ($selectedYear) {
            $query->where('year', $selectedYear);
        }

        $payslips = $query->get();

        // Fetch Company Name & Logo from Super Admin
        $superAdmin = Admin::where('role_type', 'Super Admin')
            ->where(function ($q) {
                $q->whereNotNull('company_name')->orWhereNotNull('company_logo');
            })->first() ?? Admin::where('role_type', 'Super Admin')->first();

        return view('employee.payslips', compact(
            'employee',
            'payslips',
            'availableYears',
            'selectedYear',
            'superAdmin'
        ));
    }
}
