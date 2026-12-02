<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\EmployeeTimeline;
use App\Models\ExpenseClaim;
use App\Models\TravelRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminTravelExpenseController extends Controller
{
    public function index()
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $travelQuery = TravelRequest::with('employee')->latest();
        $admin->applyEmployeeScope($travelQuery, 'employee_id');
        $travelRequests = $travelQuery->get();

        $expenseQuery = ExpenseClaim::with(['employee', 'travelRequest'])->latest();
        $admin->applyEmployeeScope($expenseQuery, 'employee_id');
        $expenseClaims = $expenseQuery->get();

        return view('admin.travel-expenses', compact('travelRequests', 'expenseClaims'));
    }

    public function updateTravel(Request $request, $id)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $travel = TravelRequest::findOrFail($id);

        if (!$admin->canAccessEmployee($travel->employee_id)) {
            return back()->with('error', 'Access Denied: You can only process travel requests for your reporting team.');
        }

        if ($admin->isSelfEmployee($travel->employee_id)) {
            return back()->with('error', 'Action Denied: You cannot approve or reject your own travel request.');
        }

        $request->validate([
            'status'       => 'required|in:Pending,Approved,Rejected,Changes Requested',
            'admin_remark' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($request, $travel) {
            $travel->update([
                'status'       => $request->status,
                'admin_remark' => $request->admin_remark,
            ]);

            if (in_array($request->status, ['Approved', 'Rejected'])) {
                EmployeeTimeline::create([
                    'employee_id' => $travel->employee_id,
                    'event_type'  => 'Note',
                    'title'       => "Travel Request {$request->status}: {$travel->destination}",
                    'description' => "Travel from {$travel->departure_date->format('M d, Y')}. Remark: " . ($request->admin_remark ?: 'None'),
                    'event_date'  => now(),
                ]);
            }
        });

        return back()->with('success', 'Travel request processed successfully.');
    }

    public function updateExpense(Request $request, $id)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $expense = ExpenseClaim::findOrFail($id);

        if (!$admin->canAccessEmployee($expense->employee_id)) {
            return back()->with('error', 'Access Denied: You can only process expense claims for your reporting team.');
        }

        if ($admin->isSelfEmployee($expense->employee_id)) {
            return back()->with('error', 'Action Denied: You cannot process or reimburse your own expense claim.');
        }

        $request->validate([
            'status'            => 'required|in:Pending,Approved,Reimbursed,Rejected,Needs Correction',
            'payment_reference' => 'required_if:status,Reimbursed|nullable|string|max:255',
            'admin_remark'      => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($request, $expense) {
            $data = [
                'status'       => $request->status,
                'admin_remark' => $request->admin_remark,
            ];

            if ($request->status === 'Reimbursed') {
                $data['payment_reference'] = $request->payment_reference;
                $data['reimbursed_date']   = Carbon::now();
            }

            $expense->update($data);

            if ($request->status === 'Reimbursed') {
                EmployeeTimeline::create([
                    'employee_id' => $expense->employee_id,
                    'event_type'  => 'Note',
                    'title'       => "Expense Reimbursed: {$expense->currency} {$expense->amount}",
                    'description' => "Category: {$expense->category}. Ref: {$request->payment_reference}",
                    'event_date'  => now(),
                ]);
            }
        });

        return back()->with('success', 'Expense claim processed successfully.');
    }
}