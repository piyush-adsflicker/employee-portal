<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExpenseClaim;
use App\Models\TravelRequest;
use App\Models\EmployeeTimeline;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdminTravelExpenseController extends Controller
{
    public function index()
    {
        $travelRequests = TravelRequest::with('employee')->latest()->get();
        $expenseClaims = ExpenseClaim::with(['employee', 'travelRequest'])->latest()->get();

        return view('admin.travel-expenses', compact('travelRequests', 'expenseClaims'));
    }

    public function updateTravel(Request $request, $id)
    {
        $travel = TravelRequest::findOrFail($id);

        $request->validate([
            'status'       => 'required|in:Pending,Approved,Rejected,Changes Requested',
            'admin_remark' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($request, $travel) {
            $travel->update([
                'status'       => $request->status,
                'admin_remark' => $request->admin_remark,
            ]);

            // Add to Employee 360 Timeline if finalized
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
        $expense = ExpenseClaim::findOrFail($id);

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

            // Add to Employee 360 Timeline if reimbursed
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