<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Asset;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\EmployeeTimeline;
use App\Models\Holiday;
use App\Models\LeaveAdjustment;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\Shift;
use App\Services\CsvExportService;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class EmployeeController extends Controller
{
    /**
     * Ensures a team-scoped manager can only access their assigned team members.
     */
    private function ensureEmployeeAccess(int $employeeId): void
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        if (!$admin->canAccessEmployee($employeeId)) {
            throw new HttpResponseException(
                redirect()
                    ->route('admin.employees.index')
                    ->with('error', 'Access Denied: This employee is not part of your reporting team.')
            );
        }
    }

    public function index(Request $request, CsvExportService $csvExport)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $query = Employee::with(['department', 'designation', 'shift', 'reportingManager'])
            ->withCount('teamMembers')
            ->latest();

        $admin->applyEmployeeScope($query, 'id');

        $employees = $query->get();

        if ($request->query('export') === 'csv') {
            return $csvExport->download(
                'employee_directory_' . now()->format('d-m-Y') . '.csv',
                [
                    'Employee ID',
                    'Full Name',
                    'Email',
                    'Phone Number',
                    'Department',
                    'Designation',
                    'Reporting Manager',
                    'Shift',
                    'Employment Type',
                    'Joining Date',
                    'Exit Date',
                    'Account Status',
                    'Annual CTC',
                    'PAN Number',
                    'PF UAN',
                    'Bank Name',
                    'Bank Account No',
                    'Bank IFSC',
                ],
                $employees->map(fn($emp) => [
                    $emp->emp_id,
                    $emp->emp_name,
                    $emp->email ?? '',
                    CsvExportService::asText($emp->phone_number),
                    $emp->department->dept_name ?? 'N/A',
                    $emp->designation->designation_name ?? 'N/A',
                    $emp->reportingManager ? ($emp->reportingManager->emp_name . ' (' . $emp->reportingManager->emp_id . ')') : 'Independent',
                    $emp->shift->shift_name ?? 'Unassigned',
                    $emp->employment_type,
                    $emp->joining_date ? $emp->joining_date->format('Y-m-d') : '',
                    $emp->exit_date ? $emp->exit_date->format('Y-m-d') : '',
                    $emp->is_active ? 'Active' : 'Inactive',
                    number_format((float) $emp->salary_ctc, 2, '.', ''),
                    strtoupper((string) ($emp->pan_number ?? '')),
                    CsvExportService::asText($emp->pf_uan),
                    $emp->bank_name ?? '',
                    CsvExportService::asText($emp->bank_account_no),
                    strtoupper((string) ($emp->bank_ifsc ?? '')),
                ])
            );
        }

        return view('admin.employees.index', compact('employees'));
    }

    public function create()
    {
        $departments  = Department::where('is_active', true)->get();
        $designations = Designation::where('is_active', true)->get();
        $shifts       = Shift::all();

        // Single-level rule: Only active top-level employees (no manager of their own) can be Reporting Managers
        $managers = Employee::with(['department', 'designation'])
            ->where('is_active', true)
            ->whereNull('reporting_manager_id')
            ->orderBy('emp_name')
            ->get();

        // Auto-Generate Employee ID
        $lastEmployee = Employee::orderBy('id', 'desc')->first();
        $nextNumber = 1;

        if ($lastEmployee && preg_match('/EMP-(\d+)/', $lastEmployee->emp_id, $matches)) {
            $nextNumber = intval($matches[1]) + 1;
        }
        $nextEmpId = 'EMP-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        return view('admin.employees.create', compact('departments', 'designations', 'shifts', 'managers', 'nextEmpId'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'emp_id'                     => 'required|string|max:50|unique:employees,emp_id',
            'emp_name'                   => 'required|string|max:255',
            'email'                      => 'required|email|max:255|unique:employees,email',
            'phone_number'               => 'nullable|string|max:20',
            'department_id'              => 'nullable|exists:departments,id',
            'designation_id'             => 'nullable|exists:designations,id',
            'reporting_manager_id'       => 'nullable|exists:employees,id',
            'shift_id'                   => 'nullable|exists:shifts,id',
            'joining_date'               => 'nullable|date',
            'employment_type'            => 'required|string|max:50',
            'salary_ctc'                 => 'required|numeric|min:0',
            'skills'                     => 'nullable|string',
            'previous_experience'        => 'nullable|string',
            'emergency_contact_name'     => 'nullable|string|max:255',
            'emergency_contact_phone'    => 'nullable|string|max:20',
            'emergency_contact_relation' => 'nullable|string|max:50',
            'password'                   => 'required|string|min:8',

            'pan_number'                 => 'nullable|string|max:20',
            'aadhaar_number'             => 'nullable|string|max:20',
            'pf_uan'                     => 'nullable|string|max:20',
            'bank_name'                  => 'nullable|string|max:255',
            'bank_account_no'            => 'nullable|string|max:100',
            'bank_ifsc'                  => 'nullable|string|max:50',

            'educations.*.level'         => 'required|string',
            'educations.*.institution'   => 'required|string',
            'experiences.*.company_name' => 'required|string',
            'experiences.*.job_role'     => 'required|string',
            'experiences.*.from_date'    => 'required|date',
            'experiences.*.to_date'      => 'required|date|after_or_equal:experiences.*.from_date',
        ]);

        // Enforce single-level reporting rule
        if ($request->filled('reporting_manager_id')) {
            $selectedManager = Employee::find($request->reporting_manager_id);
            if (!$selectedManager || !$selectedManager->canHaveTeamMembers()) {
                return back()
                    ->withErrors([
                        'reporting_manager_id' => 'Single-level hierarchy rule: The selected employee already reports to another manager and cannot have team members.'
                    ])
                    ->withInput();
            }
        }

        $data                         = $request->except(['password', 'educations', 'experiences']);
        $data['password']             = Hash::make($request->password);
        $data['is_active']            = true;
        $data['reporting_manager_id'] = $request->filled('reporting_manager_id') ? (int) $request->reporting_manager_id : null;

        // If joining_date is in the future and HR selected Probation, set status to Pre-onboarding
        if (!empty($data['joining_date']) && Carbon::parse($data['joining_date'])->gt(Carbon::today())) {
            if ($data['employment_type'] === 'Probation') {
                $data['employment_type'] = 'Pre-onboarding';
            }
        }

        DB::transaction(function () use ($request, $data) {
            $employee = Employee::create($data);

            if ($request->has('educations')) {
                foreach ($request->educations as $edu) {
                    $employee->educations()->create($edu);
                }
            }

            if ($request->has('experiences')) {
                foreach ($request->experiences as $exp) {
                    $employee->experiences()->create($exp);
                }
            }

            $isPreOnboarding = $employee->employment_type === 'Pre-onboarding';

            EmployeeTimeline::create([
                'employee_id' => $employee->id,
                'event_type'  => 'Joining',
                'title'       => $isPreOnboarding ? 'Candidate Added (Pre-onboarding)' : 'Joined the Organization',
                'description' => ($isPreOnboarding ? 'Tentative Joining Date: ' : 'Joined on ')
                    . ($employee->joining_date ? $employee->joining_date->format('d M, Y') : now()->format('d M, Y'))
                    . ' as ' . ($employee->designation->designation_name ?? 'Staff')
                    . ' (' . $employee->employment_type . ').',
                'event_date'  => $employee->joining_date ?? now(),
            ]);

            // If directly hired as Full-Time (already confirmed), assign prorated leaves immediately
            if ($employee->employment_type === 'Full-Time') {
                $this->allocateProratedLeaves($employee, $employee->joining_date ?? now());
            }
        });

        return redirect()->route('admin.employees.index')->with('success', 'Employee profile created successfully!');
    }

    /**
     * Probation & Confirmation Workflow:
     * Confirms an employee (ends Probation) and automatically assigns prorated standard leave balances.
     */
    public function confirmEmployee(Employee $employee)
    {
        $this->ensureEmployeeAccess($employee->id);

        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        if ($admin->isSelfEmployee($employee->id)) {
            return back()->with('error', 'Action Denied: You cannot confirm your own probation status.');
        }

        if ($employee->employment_type === 'Full-Time') {
            return back()->with('error', "{$employee->emp_name} is already a confirmed Full-Time employee.");
        }

        DB::transaction(function () use ($employee) {
            $previousStatus = $employee->employment_type;
            $employee->update([
                'employment_type' => 'Full-Time',
            ]);

            // Calculate & assign prorated leave balances from today's confirmation date
            $allocatedSummary = $this->allocateProratedLeaves($employee, Carbon::today());

            EmployeeTimeline::create([
                'employee_id' => $employee->id,
                'event_type'  => 'Promotion',
                'title'       => 'Probation Completed & Confirmed',
                'description' => "Transitioned from {$previousStatus} to Confirmed Full-Time status. Leave balances assigned ({$allocatedSummary}).",
                'event_date'  => now(),
            ]);
        });

        return back()->with('success', "{$employee->emp_name} has been officially confirmed and prorated leave balances have been assigned!");
    }

    /**
     * Prorated Leave Allocation Helper:
     * Assigns leave balances based on remaining months in the current calendar year (inclusive of confirmation month).
     */
    private function allocateProratedLeaves(Employee $employee, $effectiveDate): string
    {
        $date = Carbon::parse($effectiveDate);
        $currentYear = (int) date('Y');

        // If confirmed in the current year, prorate by remaining months (12 - month + 1). Otherwise full 12 months.
        $remainingMonths = ((int) $date->year === $currentYear)
            ? (12 - (int) $date->month + 1)
            : 12;

        $leaveTypes = LeaveType::where('is_active', true)->get();
        $summaryParts = [];

        foreach ($leaveTypes as $type) {
            // Round to nearest 0.5 day (e.g. 7.4 -> 7.5)
            $rawQuota = ($type->default_days / 12) * $remainingMonths;
            $proratedDays = round($rawQuota * 2) / 2;

            $balance = LeaveBalance::firstOrCreate(
                [
                    'employee_id'   => $employee->id,
                    'leave_type_id' => $type->id,
                ],
                [
                    'balance' => $proratedDays,
                ]
            );

            $summaryParts[] = "{$type->name}: {$balance->balance}d";

            LeaveAdjustment::create([
                'employee_id'      => $employee->id,
                'leave_type_id'    => $type->id,
                'admin_id'         => Auth::guard('admin')->id(),
                'adjustment_type'  => 'Initial Allocation',
                'days'             => $proratedDays,
                'previous_balance' => 0,
                'new_balance'      => $proratedDays,
                'reason'           => "Automated prorated allocation upon confirmation ({$remainingMonths} months).",
            ]);
        }

        return !empty($summaryParts) ? implode(', ', $summaryParts) : 'No active leave types configured';
    }

    public function show(Employee $employee)
    {
        $this->ensureEmployeeAccess($employee->id);

        $employee->load([
            'department',
            'designation',
            'shift',
            'reportingManager.designation',
            'reportingManager.department',
            'teamMembers.designation',
            'teamMembers.department',
            'adminAccount',
            'assets',
            'documents',
            'timelines',
            'leaveBalances.leaveType',
            'educations',
            'experiences'
        ]);

        $attendanceStats = [
            'present' => $employee->attendances()->where('status', 'Present')->count(),
            'late'    => $employee->attendances()->where('status', 'Late')->count(),
            'absent'  => $employee->attendances()->where('status', 'Absent')->count(),
            'leave'   => $employee->attendances()->where('status', 'Leave')->count(),
        ];

        $recentLeaves = $employee->leaveRequests()->with('leaveType')->latest()->take(5)->get();
        $availableAssets = Asset::where('status', 'Available')->get();
        $unifiedTimeline = collect();

        foreach ($employee->timelines as $item) {
            $unifiedTimeline->push([
                'id'          => $item->id,
                'is_custom'   => true,
                'type'        => $item->event_type,
                'title'       => $item->title,
                'description' => $item->description,
                'date'        => $item->event_date,
            ]);
        }

        foreach ($employee->leaveRequests()->where('status', 'Approved')->get() as $leave) {
            $unifiedTimeline->push([
                'id'          => null,
                'is_custom'   => false,
                'type'        => 'Leave',
                'title'       => "Approved Leave: {$leave->leaveType->name} ({$leave->days} Days)",
                'description' => "From {$leave->start_date->format('d M Y')} to {$leave->end_date->format('d M Y')} — {$leave->reason}",
                'date'        => $leave->start_date,
            ]);
        }

        $unifiedTimeline = $unifiedTimeline->sortByDesc('date')->values();

        return view('admin.employees.show', compact('employee', 'attendanceStats', 'recentLeaves', 'availableAssets', 'unifiedTimeline'));
    }

    public function edit(Employee $employee)
    {
        $this->ensureEmployeeAccess($employee->id);

        $departments  = Department::where('is_active', true)->get();
        $designations = Designation::where('is_active', true)->get();
        $shifts       = Shift::all();

        // Single-level rule: Eligible managers are active employees who do not report to anyone else
        $managers = Employee::with(['department', 'designation'])
            ->where('is_active', true)
            ->whereNull('reporting_manager_id')
            ->where('id', '!=', $employee->id)
            ->orderBy('emp_name')
            ->get();

        $employee->load(['educations', 'experiences', 'adminAccount']);

        $teamMembersCount    = $employee->teamMembers()->count();
        $hasTeamMembers      = $teamMembersCount > 0;
        $isTeamScopedManager = $employee->adminAccount && $employee->adminAccount->isTeamScoped();

        return view('admin.employees.edit', compact(
            'employee',
            'departments',
            'designations',
            'shifts',
            'managers',
            'hasTeamMembers',
            'teamMembersCount',
            'isTeamScopedManager'
        ));
    }

    public function update(Request $request, Employee $employee)
    {
        $this->ensureEmployeeAccess($employee->id);

        $request->validate([
            'emp_name'                   => 'required|string|max:255',
            'email'                      => 'required|email|max:255|unique:employees,email,' . $employee->id,
            'phone_number'               => 'nullable|string|max:20',
            'department_id'              => 'nullable|exists:departments,id',
            'designation_id'             => 'nullable|exists:designations,id',
            'reporting_manager_id'       => 'nullable|exists:employees,id',
            'shift_id'                   => 'nullable|exists:shifts,id',
            'joining_date'               => 'nullable|date',
            'employment_type'            => 'required|string|max:50',
            'salary_ctc'                 => 'required|numeric|min:0',
            'skills'                     => 'nullable|string',
            'previous_experience'        => 'nullable|string',
            'emergency_contact_name'     => 'nullable|string|max:255',
            'emergency_contact_phone'    => 'nullable|string|max:20',
            'emergency_contact_relation' => 'nullable|string|max:50',
            'exit_date'                  => 'nullable|date',
            'is_active'                  => 'required|boolean',
            'password'                   => 'nullable|string|min:8',

            'pan_number'                 => 'nullable|string|max:20',
            'aadhaar_number'             => 'nullable|string|max:20',
            'pf_uan'                     => 'nullable|string|max:20',
            'bank_name'                  => 'nullable|string|max:255',
            'bank_account_no'            => 'nullable|string|max:100',
            'bank_ifsc'                  => 'nullable|string|max:50',

            // Allow optional ID for syncing
            'educations.*.id'            => 'nullable|integer|exists:employee_educations,id',
            'educations.*.level'         => 'required|string',
            'educations.*.institution'   => 'required|string',
            'experiences.*.id'           => 'nullable|integer|exists:employee_experiences,id',
            'experiences.*.company_name' => 'required|string',
            'experiences.*.job_role'     => 'required|string',
            'experiences.*.from_date'    => 'required|date',
            'experiences.*.to_date'      => 'required|date|after_or_equal:experiences.*.from_date',
        ]);

        // Enforce single-level reporting hierarchy rules
        if ($request->filled('reporting_manager_id')) {
            $proposedManagerId = (int) $request->reporting_manager_id;

            // 1. Prevent assigning employee as their own manager
            if ($proposedManagerId === (int) $employee->id) {
                return back()
                    ->withErrors(['reporting_manager_id' => 'An employee cannot be assigned as their own Reporting Manager.'])
                    ->withInput();
            }

            // 2. Prevent placing a manager with existing team members under another manager
            if ($employee->hasTeamMembers()) {
                return back()
                    ->withErrors(['reporting_manager_id' => 'Single-level hierarchy rule: This employee has assigned team members and cannot report under another manager.'])
                    ->withInput();
            }

            // 3. Prevent placing a Team-Only linked manager under another manager
            if ($employee->adminAccount && $employee->adminAccount->isTeamScoped()) {
                return back()
                    ->withErrors(['reporting_manager_id' => 'This employee is linked to a Team-Only Manager account and cannot report under another manager.'])
                    ->withInput();
            }

            // 4. Prevent assigning a subordinate as a Reporting Manager
            $selectedManager = Employee::find($proposedManagerId);
            if (!$selectedManager || !$selectedManager->canHaveTeamMembers()) {
                return back()
                    ->withErrors(['reporting_manager_id' => 'Single-level hierarchy rule: The selected Reporting Manager already reports to someone else.'])
                    ->withInput();
            }
        }

        $data = $request->except(['password', 'educations', 'experiences', 'emp_id']);
        $data['reporting_manager_id'] = $request->filled('reporting_manager_id') ? (int) $request->reporting_manager_id : null;

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        // Wrapped in database transaction
        DB::transaction(function () use ($request, $employee, $data) {
            $employee->update($data);

            // Smart sync: Educations
            $submittedEduIds = collect($request->educations)->pluck('id')->filter()->toArray();
            $employee->educations()->whereNotIn('id', $submittedEduIds)->delete();

            if ($request->has('educations')) {
                foreach ($request->educations as $edu) {
                    if (!empty($edu['id'])) {
                        $employee->educations()->where('id', $edu['id'])->update($edu);
                    } else {
                        $employee->educations()->create($edu);
                    }
                }
            }

            // Smart sync: Experiences
            $submittedExpIds = collect($request->experiences)->pluck('id')->filter()->toArray();
            $employee->experiences()->whereNotIn('id', $submittedExpIds)->delete();

            if ($request->has('experiences')) {
                foreach ($request->experiences as $exp) {
                    if (!empty($exp['id'])) {
                        $employee->experiences()->where('id', $exp['id'])->update($exp);
                    } else {
                        $employee->experiences()->create($exp);
                    }
                }
            }
        });

        return redirect()->route('admin.employees.show', $employee->id)->with('success', 'Employee 360° profile updated!');
    }

    // --- 360° DOCUMENT UPLOAD ---
    public function storeDocument(Request $request, Employee $employee)
    {
        $this->ensureEmployeeAccess($employee->id);

        $request->validate([
            'title'         => 'required|string|max:255',
            'document_type' => 'required|string|max:100',
            'document_file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
            'expiry_date'   => 'nullable|date',
            'remarks'       => 'nullable|string|max:500',
        ]);

        $uploadPath = public_path('uploads/documents');
        if (!File::exists($uploadPath)) {
            File::makeDirectory($uploadPath, 0755, true);
        }

        $file = $request->file('document_file');
        $filename = $employee->emp_id . '_' . time() . '.' . $file->getClientOriginalExtension();
        $file->move($uploadPath, $filename);

        EmployeeDocument::create([
            'employee_id'   => $employee->id,
            'title'         => $request->title,
            'document_type' => $request->document_type,
            'file_path'     => 'uploads/documents/' . $filename,
            'expiry_date'   => $request->expiry_date,
            'remarks'       => $request->remarks,
        ]);

        return back()->with('success', 'Document uploaded to employee vault!');
    }

    public function destroyDocument(EmployeeDocument $document)
    {
        $this->ensureEmployeeAccess($document->employee_id);

        if (File::exists(public_path($document->file_path))) {
            File::delete(public_path($document->file_path));
        }
        $document->delete();
        return back()->with('success', 'Document deleted.');
    }

    // --- 360° TIMELINE MILESTONES ---
    public function storeTimeline(Request $request, Employee $employee)
    {
        $this->ensureEmployeeAccess($employee->id);

        $request->validate([
            'event_type'  => 'required|in:Promotion,Appraisal,Warning,Performance,Note,Exit',
            'title'       => 'required|string|max:255',
            'event_date'  => 'required|date',
            'description' => 'nullable|string|max:1000',
        ]);

        EmployeeTimeline::create([
            'employee_id' => $employee->id,
            'event_type'  => $request->event_type,
            'title'       => $request->title,
            'event_date'  => $request->event_date,
            'description' => $request->description,
        ]);

        if ($request->event_type === 'Exit') {
            $employee->update([
                'exit_date' => $request->event_date,
                'is_active' => false,
            ]);
        }

        return back()->with('success', 'Timeline event logged successfully!');
    }

    public function destroyTimeline(EmployeeTimeline $timeline)
    {
        $this->ensureEmployeeAccess($timeline->employee_id);

        $timeline->delete();
        return back()->with('success', 'Timeline entry removed.');
    }

    // --- 360° ASSET QUICK ASSIGN & RETURN ---
    public function assignAsset(Request $request, Employee $employee)
    {
        $this->ensureEmployeeAccess($employee->id);

        if (!$employee->is_active) {
            return back()->with('error', 'Action Denied: Cannot assign assets to an inactive or suspended employee.');
        }

        $request->validate([
            'asset_id' => 'required|exists:assets,id',
        ]);

        $asset = Asset::findOrFail($request->asset_id);
        $asset->update([
            'employee_id' => $employee->id,
            'status'      => 'Assigned',
            'issue_date'  => now()->format('Y-m-d'),
        ]);

        EmployeeTimeline::create([
            'employee_id' => $employee->id,
            'event_type'  => 'Asset',
            'title'       => "Asset Assigned: {$asset->asset_name} ({$asset->asset_code})",
            'description' => "Category: {$asset->category} | Condition: {$asset->condition}",
            'event_date'  => now(),
        ]);

        return back()->with('success', 'Asset successfully assigned to employee!');
    }

    public function returnAsset(Request $request, Employee $employee, Asset $asset)
    {
        $this->ensureEmployeeAccess($employee->id);

        $asset->update([
            'employee_id' => null,
            'status'      => 'Available',
            'return_date' => now()->format('Y-m-d'),
        ]);

        EmployeeTimeline::create([
            'employee_id' => $employee->id,
            'event_type'  => 'Asset',
            'title'       => "Asset Returned: {$asset->asset_name} ({$asset->asset_code})",
            'description' => "Category: {$asset->category}. Marked as Available in inventory.",
            'event_date'  => now(),
        ]);

        return back()->with('success', 'Asset returned and placed back in available inventory!');
    }

    public function attendance(Employee $employee)
    {
        $this->ensureEmployeeAccess($employee->id);

        $startOfYear = Carbon::now()->startOfYear();
        $endOfYear = Carbon::now()->endOfYear();

        $attendances = Attendance::with('shift')
            ->where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$startOfYear, $endOfYear])
            ->get();

        $holidays = Holiday::where('is_active', true)
            ->whereBetween('date', [$startOfYear, $endOfYear])
            ->get();

        $calendarEvents = [];

        foreach ($attendances as $att) {
            $color = '#94a3b8';
            if ($att->status == 'Present') $color = '#059669';
            if ($att->status == 'Late') $color = '#e78b22';
            if ($att->status == 'Half Day') $color = '#f59e0b';
            if ($att->status == 'Absent') $color = '#dc2626';
            if ($att->status == 'Leave') $color = '#2563eb';

            $calendarEvents[] = [
                'id' => $att->id,
                'title' => $att->status,
                'start' => $att->attendance_date->format('Y-m-d'),
                'backgroundColor' => $color,
                'borderColor' => $color,
                'extendedProps' => [
                    'type' => 'attendance',
                    'record_id' => $att->id,
                    'check_in' => $att->check_in_time ? $att->check_in_time->format('H:i') : '',
                    'check_out' => $att->check_out_time ? $att->check_out_time->format('H:i') : '',
                    'working_hours' => $att->working_hours,
                    'status' => $att->status,
                    'date_formatted' => $att->attendance_date->format('d M, Y')
                ]
            ];
        }

        foreach ($holidays as $hol) {
            $calendarEvents[] = [
                'title' => $hol->holiday_name,
                'start' => $hol->date->format('Y-m-d'),
                'backgroundColor' => '#8b5cf6',
                'borderColor' => '#7c3aed',
                'extendedProps' => [
                    'type' => 'holiday',
                    'description' => $hol->description
                ]
            ];
        }

        $currentSunday = clone $startOfYear;
        if (!$currentSunday->isSunday()) {
            $currentSunday->next(Carbon::SUNDAY);
        }

        while ($currentSunday->lte($endOfYear)) {
            $calendarEvents[] = [
                'title' => 'Weekly Off',
                'start' => $currentSunday->format('Y-m-d'),
                'backgroundColor' => '#f1f5f9',
                'borderColor' => '#e2e8f0',
                'textColor' => '#64748b',
                'extendedProps' => [
                    'type' => 'holiday',
                    'description' => 'Standard Weekly Off (Sunday)'
                ]
            ];
            $currentSunday->addWeek();
        }

        return view('admin.employees.attendance', compact('employee', 'calendarEvents'));
    }

    /**
     * Single-Level Teams & Reporting Directory.
     * Org-Wide admins see all Reporting Managers and unassigned staff.
     * Team-Only managers see only their own team card.
     */
    public function teams()
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $departments = Department::where('is_active', true)->orderBy('dept_name')->get();

        if ($admin->isTeamScoped()) {
            $managerProfile = $admin->employee_id
                ? Employee::with([
                    'department',
                    'designation',
                    'adminAccount',
                    'teamMembers' => fn($q) => $q->where('is_active', true)
                        ->with(['department', 'designation'])
                        ->orderBy('emp_name'),
                ])->find($admin->employee_id)
                : null;

            $managers = $managerProfile ? collect([$managerProfile]) : collect();
            $unassignedEmployees = collect();
            $eligibleManagers = collect();
            $assignableEmployees = collect();
        } else {
            $managers = Employee::with([
                'department',
                'designation',
                'adminAccount',
                'teamMembers' => fn($q) => $q->where('is_active', true)
                    ->with(['department', 'designation'])
                    ->orderBy('emp_name'),
            ])
                ->where('is_active', true)
                ->whereNull('reporting_manager_id')
                ->where(function ($q) {
                    $q->whereHas('teamMembers', fn($sub) => $sub->where('is_active', true))
                        ->orWhereHas('adminAccount', fn($sub) => $sub->where('access_scope', 'team_only')->orWhere('role_type', 'Manager'));
                })
                ->orderBy('emp_name')
                ->get();

            $managerIds = $managers->pluck('id')->toArray();

            $unassignedEmployees = Employee::with(['department', 'designation', 'adminAccount'])
                ->where('is_active', true)
                ->whereNull('reporting_manager_id')
                ->whereNotIn('id', $managerIds)
                ->orderBy('emp_name')
                ->get();

            $eligibleManagers = Employee::with(['department', 'designation'])
                ->where('is_active', true)
                ->whereNull('reporting_manager_id')
                ->orderBy('emp_name')
                ->get();

            // Employees eligible to be assigned as team members under the single-level rule
            $assignableEmployees = Employee::with(['department', 'designation', 'reportingManager'])
                ->where('is_active', true)
                ->whereDoesntHave('teamMembers')
                ->whereDoesntHave('adminAccount', fn($q) => $q->where('access_scope', 'team_only'))
                ->orderBy('emp_name')
                ->get();
        }

        $stats = [
            'managers'   => $managers->count(),
            'mapped'     => $managers->sum(fn($m) => $m->teamMembers->count()),
            'unassigned' => $unassignedEmployees->count(),
        ];

        return view('admin.teams', compact(
            'admin',
            'managers',
            'unassignedEmployees',
            'eligibleManagers',
            'assignableEmployees',
            'departments',
            'stats'
        ));
    }

    /**
     * Bulk-sync direct team members for a specific Reporting Manager.
     */
    public function syncTeamMembers(Request $request, Employee $manager)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        if ($admin->isTeamScoped()) {
            return back()->with('error', 'Access Denied: Only Organization-Wide Admins/HR can manage team assignments.');
        }

        if (!$manager->canHaveTeamMembers()) {
            return back()->with('error', 'Single-level hierarchy rule: This employee reports to another manager and cannot manage a team.');
        }

        $request->validate([
            'member_ids'   => 'nullable|array',
            'member_ids.*' => 'exists:employees,id',
        ]);

        // Exclude self from submitted member IDs
        $memberIds = collect($request->input('member_ids', []))
            ->map(fn($id) => (int) $id)
            ->reject(fn($id) => $id === (int) $manager->id)
            ->unique()
            ->values()
            ->toArray();

        if (!empty($memberIds)) {
            $invalidMember = Employee::whereIn('id', $memberIds)
                ->where(function ($q) {
                    $q->whereHas('teamMembers')
                        ->orWhereHas('adminAccount', fn($sub) => $sub->where('access_scope', 'team_only'));
                })
                ->first();

            if ($invalidMember) {
                return back()->with('error', "Single-level hierarchy rule: {$invalidMember->emp_name} is already a Reporting Manager and cannot be assigned under another manager.");
            }
        }

        DB::transaction(function () use ($manager, $memberIds) {
            // Unassign members who were unchecked from this manager's team
            Employee::where('reporting_manager_id', $manager->id)
                ->when(!empty($memberIds), fn($q) => $q->whereNotIn('id', $memberIds))
                ->update(['reporting_manager_id' => null]);

            // Assign all checked members to this manager
            if (!empty($memberIds)) {
                Employee::whereIn('id', $memberIds)
                    ->update(['reporting_manager_id' => $manager->id]);
            }
        });

        return back()->with('success', "Team members updated for {$manager->emp_name}!");
    }

    /**
     * Quick-assign or unassign an employee's Reporting Manager from the Teams Directory.
     */
    public function updateReportingManager(Request $request, Employee $employee)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        if ($admin->isTeamScoped()) {
            return back()->with('error', 'Access Denied: Only Organization-Wide Admins/HR can modify reporting lines.');
        }

        $request->validate([
            'reporting_manager_id' => 'nullable|exists:employees,id',
        ]);

        if ($request->filled('reporting_manager_id')) {
            $proposedManagerId = (int) $request->reporting_manager_id;

            if ($proposedManagerId === (int) $employee->id) {
                return back()->with('error', 'An employee cannot be assigned as their own Reporting Manager.');
            }

            if ($employee->hasTeamMembers()) {
                return back()->with('error', 'Single-level hierarchy rule: This employee already has team members and cannot report under another manager.');
            }

            if ($employee->adminAccount && $employee->adminAccount->isTeamScoped()) {
                return back()->with('error', 'This employee is linked to a Team-Only Manager account and cannot report under another manager.');
            }

            $selectedManager = Employee::find($proposedManagerId);
            if (!$selectedManager || !$selectedManager->canHaveTeamMembers()) {
                return back()->with('error', 'Single-level hierarchy rule: The selected manager already reports to someone else.');
            }

            $employee->update(['reporting_manager_id' => $proposedManagerId]);

            return back()->with('success', "{$employee->emp_name} has been assigned to {$selectedManager->emp_name} team.");
        }

        $employee->update(['reporting_manager_id' => null]);

        return back()->with('success', "{$employee->emp_name} has been removed from their reporting team.");
    }
}
