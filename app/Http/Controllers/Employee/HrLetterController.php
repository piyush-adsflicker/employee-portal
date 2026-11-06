<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\HrLetterRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class HrLetterController extends Controller
{
    public function index()
    {
        $requests = HrLetterRequest::where('employee_id', Auth::id())
            ->latest()
            ->get();

        return view('employee.hr-letters', compact('requests'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'letter_type' => 'required|string|in:Bonafide Letter,Address Proof Letter,Experience Letter,Visa Invitation Letter',
            'reason'      => 'required|string|max:1000',
            'additional_notes' => 'nullable|string|max:1000',
        ]);

        $employeeId = Auth::id();

        $recentDuplicate = HrLetterRequest::where('employee_id', $employeeId)
            ->where('letter_type', $request->letter_type)
            ->where('created_at', '>=', Carbon::now()->subDays(3))
            ->exists();

        if ($recentDuplicate) {
            return back()->with('error', "You have already requested a {$request->letter_type} recently. Please wait at least 3 days before submitting another request for the same document.");
        }

        HrLetterRequest::create([
            'employee_id'      => $employeeId,
            'letter_type'      => $request->letter_type,
            'reason'           => $request->reason,
            'additional_notes' => $request->additional_notes,
            'status'           => 'Pending'
        ]);

        return back()->with('success', 'Your HR Letter request has been submitted successfully.');
    }
}