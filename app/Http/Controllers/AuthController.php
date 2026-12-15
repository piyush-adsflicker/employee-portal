<?php

namespace App\Http\Controllers;

use App\Models\EmployeeTimeline;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function processLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);

        if (Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            $admin = Auth::guard('admin')->user();

            if (!$admin->is_active) {
                Auth::guard('admin')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->with('error', 'Your account has been suspended.');
            }

            $request->session()->regenerate();
            return redirect()->intended(route('admin.dashboard'))->with('success', 'Welcome back, ' . $admin->name . '!');
        }

        return back()->with('error', 'Invalid credentials')->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }


    // Employee Login
    public function showLoginFormEmp()
    {
        return view('employee.login');
    }

    public function loginEmp(Request $request)
    {
        $request->validate([
            'emp_id'   => ['required', 'string'],
            'password' => ['required'],
        ], [
            'emp_id.required' => 'Please enter your Employee ID or Email address.',
        ]);

        $loginInput = trim($request->emp_id);
        $field      = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'emp_id';

        $credentials = [
            $field     => $field === 'emp_id' ? strtoupper($loginInput) : strtolower($loginInput),
            'password' => $request->password,
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $employee = Auth::user();

            // 1. Check if the account is active
            if (!$employee->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->with('error', 'Your account is currently inactive or suspended. Please contact HR.')->onlyInput('emp_id');
            }

            // 2. Check Tentative Joining Date / Pre-onboarding Status
            $today = Carbon::today();
            if ($employee->joining_date && $employee->joining_date->gt($today)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->with(
                    'error',
                    'Your profile is in Pre-onboarding. Portal access will unlock on your joining date (' . $employee->joining_date->format('d M, Y') . ').'
                )->onlyInput('emp_id');
            }

            // 3. Auto-transition from 'Pre-onboarding' to 'Probation' on or after joining date
            if ($employee->employment_type === 'Pre-onboarding') {
                $employee->update(['employment_type' => 'Probation']);

                EmployeeTimeline::create([
                    'employee_id' => $employee->id,
                    'event_type'  => 'Joining',
                    'title'       => 'Onboarding Completed — Probation Started',
                    'description' => 'Employee logged in on/after joining date and transitioned from Pre-onboarding to Probation.',
                    'event_date'  => now(),
                ]);
            }

            $request->session()->regenerate();
            return redirect()->intended(route('employee.dashboard'));
        }

        return back()->with('error', 'Invalid Employee ID/Email or password.')->onlyInput('emp_id');
    }

    public function logoutEmp(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
