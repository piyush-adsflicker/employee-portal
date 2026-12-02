<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Employee;
use App\Models\OfficeIp;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OfficeIpController extends Controller
{
    private function ensureOrganizationWideAccess(bool $expectJson = false): void
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        if ($admin->isTeamScoped()) {
            if ($expectJson) {
                throw new HttpResponseException(
                    response()->json([
                        'success' => false,
                        'message' => 'Access Denied: Office IP configuration is restricted to Organization-Wide Admins.'
                    ], 403)
                );
            }

            throw new HttpResponseException(
                redirect()
                    ->route('admin.dashboard')
                    ->with('error', 'Access Denied: Office IP configuration is restricted to Organization-Wide Admins.')
            );
        }
    }

    public function index(Request $request)
    {
        $this->ensureOrganizationWideAccess();

        $officeIps = OfficeIp::with(['employees.department'])->latest()->get();
        $employees = Employee::with(['department', 'officeIps'])
            ->where('is_active', true)
            ->orderBy('emp_name')
            ->get();
        $departments = Department::where('is_active', true)->orderBy('dept_name')->get();
        $currentAdminIp = $request->ip();

        return view('admin.office-ips', compact('officeIps', 'employees', 'departments', 'currentAdminIp'));
    }

    public function store(Request $request)
    {
        $this->ensureOrganizationWideAccess();

        $request->validate([
            'office_name'    => 'required|string|max:150',
            'ip_address'     => 'required|ip|unique:office_ips,ip_address',
            'notes'          => 'nullable|string|max:255',
            'employee_ids'   => 'nullable|array',
            'employee_ids.*' => 'exists:employees,id',
        ]);

        DB::transaction(function () use ($request) {
            $officeIp = OfficeIp::create([
                'office_name' => $request->office_name,
                'ip_address'  => trim($request->ip_address),
                'notes'       => $request->notes,
                'is_active'   => true,
            ]);

            $officeIp->employees()->sync($request->employee_ids ?? []);
        });

        return back()->with('success', 'Office IP added and assigned to selected employees!');
    }

    public function update(Request $request, OfficeIp $officeIp)
    {
        $this->ensureOrganizationWideAccess();

        $request->validate([
            'office_name'    => 'required|string|max:150',
            'ip_address'     => 'required|ip|unique:office_ips,ip_address,' . $officeIp->id,
            'notes'          => 'nullable|string|max:255',
            'employee_ids'   => 'nullable|array',
            'employee_ids.*' => 'exists:employees,id',
        ]);

        DB::transaction(function () use ($request, $officeIp) {
            $officeIp->update([
                'office_name' => $request->office_name,
                'ip_address'  => trim($request->ip_address),
                'notes'       => $request->notes,
            ]);

            $officeIp->employees()->sync($request->employee_ids ?? []);
        });

        return back()->with('success', 'Office IP and employee assignments updated!');
    }

    public function toggleStatus(OfficeIp $officeIp)
    {
        $this->ensureOrganizationWideAccess(true);

        $officeIp->is_active = !$officeIp->is_active;
        $officeIp->save();

        return response()->json([
            'success'   => true,
            'is_active' => $officeIp->is_active,
            'message'   => 'Office IP restriction status updated!'
        ]);
    }

    public function destroy(OfficeIp $officeIp)
    {
        $this->ensureOrganizationWideAccess();

        $officeIp->delete();
        return back()->with('success', 'Office IP removed. Employees linked only to this IP are now unrestricted.');
    }
}