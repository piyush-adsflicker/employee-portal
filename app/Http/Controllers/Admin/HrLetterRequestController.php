<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HrLetterRequest;
use App\Models\EmployeeTimeline;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class HrLetterRequestController extends Controller
{
    public function index()
    {
        // Fetch all requests with employee details, ordered by newest first
        $requests = HrLetterRequest::with('employee')->latest()->get();
        return view('admin.hr-letters', compact('requests'));
    }

    public function update(Request $request, $id)
    {
        $hrRequest = HrLetterRequest::findOrFail($id);

        $request->validate([
            'status'        => 'required|in:Pending,In Progress,Completed,Rejected,Cancelled',
            'admin_remark'  => 'nullable|string|max:1000',
            'document_file' => 'required_if:status,Completed|nullable|file|mimes:pdf|max:5120',
        ]);

        DB::transaction(function () use ($request, $hrRequest) {
            $data = [
                'status'       => $request->status,
                'admin_remark' => $request->admin_remark,
            ];

            // If a file is uploaded (Completed status)
            if ($request->hasFile('document_file')) {
                $uploadPath = public_path('uploads/hr-letters');
                if (!File::exists($uploadPath)) {
                    File::makeDirectory($uploadPath, 0755, true);
                }

                // Delete old file if replacing
                if ($hrRequest->document_path && File::exists(public_path($hrRequest->document_path))) {
                    File::delete(public_path($hrRequest->document_path));
                }

                $file = $request->file('document_file');
                $filename = $hrRequest->employee->emp_id . '_' . time() . '_letter.' . $file->getClientOriginalExtension();
                $file->move($uploadPath, $filename);

                $data['document_path'] = 'uploads/hr-letters/' . $filename;
            }

            $hrRequest->update($data);

            // Automatically log to the employee's 360° Timeline if Completed or Rejected
            if (in_array($request->status, ['Completed', 'Rejected'])) {
                $statusText = $request->status === 'Completed' ? 'Issued' : 'Declined';
                EmployeeTimeline::create([
                    'employee_id' => $hrRequest->employee_id,
                    'event_type'  => 'Note',
                    'title'       => "HR Letter Request {$statusText}: {$hrRequest->letter_type}",
                    'description' => "Request was {$statusText}. Remarks: " . ($request->admin_remark ?: 'None'),
                    'event_date'  => now(),
                ]);
            }
        });

        return back()->with('success', 'HR Letter request processed successfully.');
    }
}