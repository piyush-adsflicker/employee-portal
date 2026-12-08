<?php

use App\Http\Controllers\Admin\AdminAttendanceController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AdminLeaveController;
use App\Http\Controllers\Admin\AdminRegularizationController;
use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Controllers\Admin\AdminTravelExpenseController;
use App\Http\Controllers\Admin\AssetController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\DesignationController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\HrLetterRequestController;
use App\Http\Controllers\Admin\LeaveReportController;
use App\Http\Controllers\Admin\OfficeIpController;
use App\Http\Controllers\Admin\OrganizationFileController;
use App\Http\Controllers\Admin\PayrollController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Employee\AttendanceController;
use App\Http\Controllers\Employee\CompanyFileController;
use App\Http\Controllers\Employee\EmpDashboardController;
use App\Http\Controllers\Employee\HrLetterController;
use App\Http\Controllers\Employee\LeaveController;
use App\Http\Controllers\Employee\PayslipController;
use App\Http\Controllers\Employee\ProfileController;
use App\Http\Controllers\Employee\RegularizationController;
use App\Http\Controllers\Employee\TravelExpenseController;
use App\Http\Controllers\PasswordResetOtpController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

// 1. Admin Guest Routes
Route::prefix('management')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'login'])->name('login');
    Route::post('login', [AuthController::class, 'processLogin'])->name('login.submit');
});

// Management Forgot Password (OTP)
Route::prefix('management/forgot-password')->name('admin.password.')->group(function () {
    Route::get('/', [PasswordResetOtpController::class, 'showForm'])->defaults('portal', 'admin')->name('request');
    Route::post('/send-otp', [PasswordResetOtpController::class, 'sendOtp'])->defaults('portal', 'admin')->name('send-otp');
    Route::post('/verify-otp', [PasswordResetOtpController::class, 'verifyOtp'])->defaults('portal', 'admin')->name('verify-otp');
    Route::post('/reset', [PasswordResetOtpController::class, 'resetPassword'])->defaults('portal', 'admin')->name('reset');
});

// 2. Admin / HR / Manager Protected Routes
Route::prefix('management')->name('admin.')->middleware(['auth:admin', 'audit.log'])->group(function () {
    // Open to all authenticated Admin/HR/Manager users
    Route::get('dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [AdminController::class, 'profile'])->name('profile');
    Route::put('/profile/update', [AdminController::class, 'updateProfile'])->name('profile.update');

    // Role & Sub-Admin Management (Super Admin / 'roles' permission)
    Route::middleware('permission:roles')->group(function () {
        Route::get('roles', [AdminRoleController::class, 'index'])->name('roles.index');
        Route::post('roles', [AdminRoleController::class, 'store'])->name('roles.store');
        Route::put('roles/{admin}', [AdminRoleController::class, 'update'])->name('roles.update');
        Route::patch('roles/{admin}/toggle-status', [AdminRoleController::class, 'toggleStatus'])->name('roles.toggle-status');
        Route::delete('roles/{admin}', [AdminRoleController::class, 'destroy'])->name('roles.destroy');
    });

    // Department Management
    Route::middleware('permission:departments')->group(function () {
        Route::get('departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::post('departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::put('departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        Route::patch('departments/{department}/toggle-status', [DepartmentController::class, 'toggleStatus'])->name('departments.toggle-status');
    });

    // Designation Management
    Route::middleware('permission:designations')->group(function () {
        Route::get('designations', [DesignationController::class, 'index'])->name('designations.index');
        Route::post('designations', [DesignationController::class, 'store'])->name('designations.store');
        Route::put('designations/{designation}', [DesignationController::class, 'update'])->name('designations.update');
        Route::patch('designations/{designation}/toggle-status', [DesignationController::class, 'toggleStatus'])->name('designations.toggle-status');
    });

    // Employee Management & 360° CRM
    Route::middleware('permission:employees')->group(function () {
        Route::resource('employees', EmployeeController::class);
        Route::post('employees/{employee}/assign-asset', [EmployeeController::class, 'assignAsset'])->name('employees.assets.assign');
        Route::post('employees/{employee}/return-asset/{asset}', [EmployeeController::class, 'returnAsset'])->name('employees.assets.return');
        Route::post('employees/{employee}/documents', [EmployeeController::class, 'storeDocument'])->name('employees.documents.store');
        Route::post('/employees/{employee}/confirm', [EmployeeController::class, 'confirmEmployee'])->name('employees.confirm');
        Route::delete('employees/documents/{document}', [EmployeeController::class, 'destroyDocument'])->name('employees.documents.destroy');
        Route::post('employees/{employee}/timeline', [EmployeeController::class, 'storeTimeline'])->name('employees.timeline.store');
        Route::delete('employees/timeline/{timeline}', [EmployeeController::class, 'destroyTimeline'])->name('employees.timeline.destroy');
        // Teams & Reporting Hierarchy Directory
        Route::get('teams', [EmployeeController::class, 'teams'])->name('teams.index');
        Route::patch('teams/employees/{employee}/manager', [EmployeeController::class, 'updateReportingManager'])->name('teams.assign-manager');
        Route::patch('teams/managers/{manager}/members', [EmployeeController::class, 'syncTeamMembers'])->name('teams.sync-members');
    });

    // Asset Management
    Route::middleware('permission:assets')->group(function () {
        Route::resource('assets', AssetController::class)->except(['create', 'show', 'edit']);
    });

    // Company / Organization Files
    Route::middleware('permission:organization_files')->group(function () {
        Route::get('/organization-files', [OrganizationFileController::class, 'index'])->name('organization.files');
        Route::post('/organization-files', [OrganizationFileController::class, 'store'])->name('organization.files.store');
        Route::put('/organization-files/{organizationFile}', [OrganizationFileController::class, 'update'])->name('organization.files.update');
        Route::delete('/organization-files/{organizationFile}', [OrganizationFileController::class, 'destroy'])->name('organization.files.destroy');
    });

    // HR Letter Requests
    Route::middleware('permission:hr_letters')->group(function () {
        Route::get('/hr-letters', [HrLetterRequestController::class, 'index'])->name('hr-letters.index');
        Route::put('/hr-letters/{id}', [HrLetterRequestController::class, 'update'])->name('hr-letters.update');
    });

    // Travel & Expense Management
    Route::middleware('permission:travel_expenses')->group(function () {
        Route::get('/travel-expenses', [AdminTravelExpenseController::class, 'index'])->name('travel-expenses.index');
        Route::put('/travel-requests/{id}', [AdminTravelExpenseController::class, 'updateTravel'])->name('travel-requests.update');
        Route::put('/expense-claims/{id}', [AdminTravelExpenseController::class, 'updateExpense'])->name('expense-claims.update');
    });

    // Shift Management
    Route::middleware('permission:shifts')->group(function () {
        Route::resource('shifts', ShiftController::class)->except(['create', 'show', 'edit']);
    });

    // Holiday Management
    Route::middleware('permission:holidays')->group(function () {
        Route::resource('holidays', HolidayController::class)->except(['create', 'show', 'edit']);
        Route::patch('holidays/{holiday}/toggle-status', [HolidayController::class, 'toggleStatus'])->name('holidays.toggle-status');
    });

    // Attendance Management
    Route::middleware('permission:attendance')->group(function () {
        Route::get('/attendance', [AdminAttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/employees/{employee}/attendance', [EmployeeController::class, 'attendance'])->name('employees.attendance');
        Route::post('/employees/{employee}/attendance', [AdminAttendanceController::class, 'store'])->name('employees.attendance.store');
        Route::put('/attendance/{attendance}/update-time', [AdminAttendanceController::class, 'updateTime'])->name('attendance.update-time');
        // Office IP Whitelist & Strict Attendance Restriction
        Route::get('/office-ips', [OfficeIpController::class, 'index'])->name('office-ips.index');
        Route::post('/office-ips', [OfficeIpController::class, 'store'])->name('office-ips.store');
        Route::put('/office-ips/{officeIp}', [OfficeIpController::class, 'update'])->name('office-ips.update');
        Route::patch('/office-ips/{officeIp}/toggle-status', [OfficeIpController::class, 'toggleStatus'])->name('office-ips.toggle');
        Route::delete('/office-ips/{officeIp}', [OfficeIpController::class, 'destroy'])->name('office-ips.destroy');
        // Attendance Regularization Approvals
        Route::get('attendance/regularizations', [AdminRegularizationController::class, 'index'])->name('attendance.regularizations.index');
        Route::put('attendance/regularizations/{regularization}', [AdminRegularizationController::class, 'process'])->name('attendance.regularizations.process');
    });

    // Leave Management
    Route::middleware('permission:leaves')->group(function () {
        Route::get('/leaves/manage', [AdminLeaveController::class, 'manageLeaves'])->name('leaves.manage');
        Route::get('/leaves/requests', [AdminLeaveController::class, 'leaveRequests'])->name('leaves.requests');
        Route::post('/leaves/types', [AdminLeaveController::class, 'storeType'])->name('leaves.types.store');
        Route::post('/leaves/balances', [AdminLeaveController::class, 'updateBalance'])->name('leaves.balances.update');
        Route::put('/leaves/types/{leaveType}', [AdminLeaveController::class, 'updateType'])->name('leaves.types.update');
        Route::put('/leaves/requests/{leaveRequest}', [AdminLeaveController::class, 'updateRequestStatus'])->name('leaves.requests.update');
    });

    Route::middleware('permission:payroll')->group(function () {
        Route::get('/payroll/structures', [PayrollController::class, 'structures'])->name('payroll.structures');
        Route::post('/payroll/structures/{employee}', [PayrollController::class, 'updateStructure'])->name('payroll.update-structure');
        Route::get('/payroll/payslips', [PayrollController::class, 'payslips'])->name('payroll.payslips');
        Route::post('/payroll/payslips/generate', [PayrollController::class, 'generatePayslips'])->name('payroll.generate');
    });

    // --- ANALYTICS & REPORTS HUB ---
    Route::middleware('permission:reports')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

        // 1. Employee Reports
        Route::prefix('reports/employees')->name('reports.employees.')->middleware('permission:employees')->group(function () {
            Route::get('/career-history', [ReportController::class, 'careerHistory'])->name('career');
            Route::get('/distribution', [ReportController::class, 'distribution'])->name('distribution');
        });

        // 2. Leave Reports
        Route::prefix('reports/leaves')->name('reports.leaves.')->middleware('permission:leaves')->group(function () {
            Route::get('/daily-status', [LeaveReportController::class, 'dailyStatus'])->name('daily');
            Route::get('/type-summary', [LeaveReportController::class, 'typeSummary'])->name('summary');
            Route::get('/employee-ledger', [LeaveReportController::class, 'employeeLedger'])->name('ledger');
            Route::get('/loss-of-pay', [LeaveReportController::class, 'lopDetails'])->name('lop');
        });

        // 3. Attendance Reports
        Route::prefix('reports/attendance')->name('reports.attendance.')->middleware('permission:attendance')->group(function () {
            Route::get('/daily-status', [ReportController::class, 'dailyAttendance'])->name('daily');
            Route::get('/early-late', [ReportController::class, 'earlyLate'])->name('early-late');
            Route::get('/presence-breakup', [ReportController::class, 'presenceBreakup'])->name('presence');
            Route::get('/payroll-data', [ReportController::class, 'payrollAttendance'])->name('payroll-data');
        });

        // 4. Finance & Expense Reports
        Route::prefix('reports/finance')->name('reports.finance.')->group(function () {
            Route::get('/expenses', [ReportController::class, 'expenseSummary'])
                ->middleware('permission:travel_expenses')->name('expenses');
            Route::get('/salary-disbursals', [ReportController::class, 'salaryDisbursals'])
                ->middleware('permission:payroll')->name('disbursals');
        });
    });

    Route::middleware('permission:audit_logs')->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});

// 3. Employee Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginFormEmp'])->name('login');
    Route::post('/login', [AuthController::class, 'loginEmp'])->name('login.submit');
});

// Employee Forgot Password (OTP)
Route::prefix('employee/forgot-password')->name('employee.password.')->group(function () {
    Route::get('/', [PasswordResetOtpController::class, 'showForm'])->defaults('portal', 'employee')->name('request');
    Route::post('/send-otp', [PasswordResetOtpController::class, 'sendOtp'])->defaults('portal', 'employee')->name('send-otp');
    Route::post('/verify-otp', [PasswordResetOtpController::class, 'verifyOtp'])->defaults('portal', 'employee')->name('verify-otp');
    Route::post('/reset', [PasswordResetOtpController::class, 'resetPassword'])->defaults('portal', 'employee')->name('reset');
});

// 4. Employee Protected Routes
Route::middleware('auth')->prefix('employee')->name('employee.')->group(function () {
    Route::post('/logout', [AuthController::class, 'logoutEmp'])->name('logout');

    // Dashboard & Attendance Actions
    Route::get('/dashboard', [EmpDashboardController::class, 'index'])->name('dashboard');
    Route::post('/check-in', [EmpDashboardController::class, 'checkIn'])->name('check-in');
    Route::post('/check-out', [EmpDashboardController::class, 'checkOut'])->name('check-out');
    Route::post('/start-break', [EmpDashboardController::class, 'startBreak'])->name('start-break');
    Route::post('/end-break', [EmpDashboardController::class, 'endBreak'])->name('end-break');

    // Profile Management
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::put('/profile/update', [ProfileController::class, 'update'])->name('profile.update');

    // Attendance History
    Route::get('/attendance/history', [AttendanceController::class, 'history'])->name('attendance.history');
    Route::get('/attendance/calendar', [AttendanceController::class, 'calendar'])->name('attendance.calendar');

    // Attendance Regularization
    Route::get('/attendance/regularizations', [RegularizationController::class, 'index'])->name('regularizations.index');
    Route::post('/attendance/regularizations', [RegularizationController::class, 'store'])->name('regularizations.store');
    Route::delete('/attendance/regularizations/{regularization}', [RegularizationController::class, 'destroy'])->name('regularizations.destroy');

    // Leave Application
    Route::get('/leaves', [LeaveController::class, 'index'])->name('leaves');
    Route::post('/leaves', [LeaveController::class, 'store'])->name('leaves.apply');

    // Company Files
    Route::get('/company-files', [CompanyFileController::class, 'index'])->name('company-files');

    // HR Letters
    Route::get('/hr-letters', [HrLetterController::class, 'index'])->name('hr-letters');
    Route::post('/hr-letters', [HrLetterController::class, 'store'])->name('hr-letters.store');

    // Travel & Expenses
    Route::get('/travel-expenses', [TravelExpenseController::class, 'index'])->name('travel-expenses');
    Route::post('/travel-requests', [TravelExpenseController::class, 'storeTravel'])->name('travel-requests.store');
    Route::post('/expense-claims', [TravelExpenseController::class, 'storeExpense'])->name('expense-claims.store');

    // Employee Payslips
    Route::get('/payslips', [PayslipController::class, 'index'])->name('payslips');
});
