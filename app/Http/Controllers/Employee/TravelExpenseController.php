<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\ExpenseClaim;
use App\Models\TravelRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class TravelExpenseController extends Controller
{
    public function index()
    {
        $employeeId = Auth::id();

        $travelRequests = TravelRequest::where('employee_id', $employeeId)->latest()->get();
        $expenseClaims = ExpenseClaim::with('travelRequest')->where('employee_id', $employeeId)->latest()->get();
        
        $approvedTravels = TravelRequest::where('employee_id', $employeeId)->where('status', 'Approved')->get();

        return view('employee.travel-expenses', compact('travelRequests', 'expenseClaims', 'approvedTravels'));
    }

    public function storeTravel(Request $request)
    {
        $request->validate([
            'purpose'           => 'required|string|max:255',
            'source'            => 'required|string|max:255',
            'destination'       => 'required|string|max:255',
            'departure_date'    => 'required|date|after_or_equal:today',
            'return_date'       => 'nullable|date|after_or_equal:departure_date',
            'estimated_budget'  => 'nullable|numeric|min:0',
            'travel_mode'       => 'required|string',
            'project_reference' => 'nullable|string|max:255',
            'additional_notes'  => 'nullable|string|max:1000',
        ]);

        $data = $request->all();
        $data['employee_id'] = Auth::id();
        $data['status'] = 'Pending';

        TravelRequest::create($data);

        return back()->with('success', 'Travel request submitted successfully. Awaiting approval.');
    }

    public function storeExpense(Request $request)
    {
        $request->validate([
            'expense_date'      => 'required|date|before_or_equal:today',
            'category'          => 'required|string',
            'amount'            => 'required|numeric|min:1',
            'description'       => 'required|string|max:1000',
            'travel_request_id' => 'nullable|exists:travel_requests,id',
            'receipt_file'      => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $uploadPath = public_path('uploads/expenses');
        if (!File::exists($uploadPath)) {
            File::makeDirectory($uploadPath, 0755, true);
        }

        $file = $request->file('receipt_file');
        $filename = Auth::user()->emp_id . '_' . time() . '_receipt.' . $file->getClientOriginalExtension();
        $file->move($uploadPath, $filename);

        ExpenseClaim::create([
            'employee_id'       => Auth::id(),
            'travel_request_id' => $request->travel_request_id,
            'expense_date'      => $request->expense_date,
            'category'          => $request->category,
            'amount'            => $request->amount,
            'description'       => $request->description,
            'receipt_path'      => 'uploads/expenses/' . $filename,
            'status'            => 'Pending'
        ]);

        return back()->with('success', 'Expense claim submitted successfully.');
    }
}