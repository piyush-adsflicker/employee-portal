<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class LogAdminActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only log state-changing requests (POST, PUT, DELETE) by authenticated Admins/HR/Managers
        if (
            Auth::guard('admin')->check() &&
            in_array($request->method(), ['POST', 'PUT', 'DELETE']) &&
            !$request->routeIs('admin.login*', 'admin.logout')
        ) {
            if (session()->has('errors') || session()->has('error') || $response->getStatusCode() >= 400) {
                return $response;
            }

            $admin = Auth::guard('admin')->user();
            $routeName = $request->route()?->getName() ?? '';

            [$module, $action, $description] = $this->resolveActivityDetails($request, $routeName);

            // Sanitize payload (remove passwords, tokens, and raw file objects)
            $cleanPayload = collect($request->except([
                '_token',
                '_method',
                'password',
                'password_confirmation',
                'document_file',
                'company_logo',
                'profile_photo'
            ]))->filter(fn($val) => !is_null($val) && $val !== '')->toArray();

            $roleLabel = ($admin->role_type === 'Custom' && $admin->custom_role_name)
                ? $admin->custom_role_name
                : ($admin->role_type ?? 'Admin');

            AuditLog::create([
                'admin_id'    => $admin->id,
                'admin_name'  => $admin->name,
                'admin_role'  => $roleLabel,
                'action'      => $action,
                'module'      => $module,
                'description' => $description,
                'payload'     => !empty($cleanPayload) ? $cleanPayload : null,
                'ip_address'  => $request->ip(),
            ]);
        }

        return $response;
    }

    private function resolveActivityDetails(Request $request, string $routeName): array
    {
        // Map route prefix to clean Module Name
        $moduleMap = [
            'admin.departments'     => 'Departments',
            'admin.designations'    => 'Designations',
            'admin.employees'       => 'Employee 360° CRM',
            'admin.teams'           => 'Teams & Reporting',
            'admin.attendance.regularizations' => 'Attendance Regularization',
            'admin.attendance'      => 'Attendance',
            'admin.shifts'          => 'Shifts',
            'admin.holidays'        => 'Holidays',
            'admin.assets'          => 'Asset Management',
            'admin.leaves'          => 'Leave Management',
            'admin.organization'    => 'Company Files',
            'admin.hr-letters'      => 'HR Letters',
            'admin.travel-requests' => 'Travel & Expenses',
            'admin.expense-claims'  => 'Travel & Expenses',
            'admin.payroll'         => 'Payroll & Salary',
            'admin.roles'           => 'Roles & Sub-Admins',
            'admin.profile'         => 'Admin Profile',
            'admin.office-ips'      => 'Office IP Control',
        ];

        $module = 'System';
        foreach ($moduleMap as $prefix => $label) {
            if (str_starts_with($routeName, $prefix)) {
                $module = $label;
                break;
            }
        }

        // Determine Action Type
        $method = $request->method();
        if (str_contains($routeName, 'toggle-status')) {
            $action = 'Status Toggled';
        } elseif (str_contains($routeName, 'generate')) {
            $action = 'Generated';
        } elseif (str_contains($routeName, 'regularizations.process')) {
            $action = $request->input('status', 'Processed');
        } elseif ($method === 'POST') {
            $action = 'Created';
        } elseif ($method === 'PUT') {
            $action = 'Updated';
        } elseif ($method === 'DELETE') {
            $action = 'Deleted';
        } else {
            $action = 'Processed';
        }

        // Extract human-readable target from route parameters or request inputs
        $targetDetails = [];
        foreach ($request->route()?->parameters() ?? [] as $paramKey => $paramVal) {
            if (is_object($paramVal)) {
                $label = $paramVal->emp_name
                    ?? $paramVal->employee?->emp_name
                    ?? $paramVal->dept_name
                    ?? $paramVal->designation_name
                    ?? $paramVal->shift_name
                    ?? $paramVal->holiday_name
                    ?? $paramVal->asset_name
                    ?? $paramVal->title
                    ?? $paramVal->name
                    ?? $paramVal->office_name
                    ?? ('#' . $paramVal->id);
                $targetDetails[] = "{$label}";
            } else {
                $targetDetails[] = "#{$paramVal}";
            }
        }

        // Fallback to key request fields if no route parameter object was bound
        $inputIdentifier = $request->input('emp_name')
            ?? $request->input('dept_name')
            ?? $request->input('designation_name')
            ?? $request->input('shift_name')
            ?? $request->input('holiday_name')
            ?? $request->input('asset_name')
            ?? $request->input('title')
            ?? $request->input('name');

        if ($inputIdentifier && !in_array($inputIdentifier, $targetDetails)) {
            $targetDetails[] = $inputIdentifier;
        }

        if ($request->filled('status')) {
            $targetDetails[] = "Status: " . $request->input('status');
        }

        // Use the controller's flash message if available for a natural description
        $flashSuccess = session('success');
        $targetStr = !empty($targetDetails) ? ' [' . implode(' | ', $targetDetails) . ']' : '';

        $description = $flashSuccess
            ? ($flashSuccess . $targetStr)
            : ("{$action} record in {$module}{$targetStr}");

        return [$module, $action, $description];
    }
}