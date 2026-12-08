<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetOtpMail;
use App\Models\Admin;
use App\Models\Employee;
use App\Models\PasswordResetOtp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PasswordResetOtpController extends Controller
{
    private const OTP_EXPIRY_MINUTES = 10;
    private const RESEND_COOLDOWN_SECONDS = 60;
    private const MAX_OTP_ATTEMPTS = 5;

    private function sessionKey(string $portal): string
    {
        return "password_reset_otp_{$portal}";
    }

    public function showForm(Request $request, string $portal)
    {
        $sessionKey = $this->sessionKey($portal);

        // Allow starting over cleanly
        if ($request->boolean('reset')) {
            $request->session()->forget($sessionKey);
            return redirect()->route($portal === 'admin' ? 'admin.password.request' : 'employee.password.request');
        }

        $state = $request->session()->get($sessionKey, ['step' => 1]);
        $step  = (int) ($state['step'] ?? 1);
        $resendWait = 0;

        if ($step > 1) {
            $record = !empty($state['otp_id']) ? PasswordResetOtp::find($state['otp_id']) : null;

            if (!$record || $record->portal !== $portal || now()->gt($record->expires_at)) {
                $request->session()->forget($sessionKey);
                $state = ['step' => 1];
                $step  = 1;
            } elseif ($step === 2) {
                $elapsed = time() - $record->created_at->getTimestamp();
                $resendWait = max(0, self::RESEND_COOLDOWN_SECONDS - $elapsed);
            }
        }

        return view('auth.forgot-password', [
            'portal'      => $portal,
            'isAdmin'     => $portal === 'admin',
            'step'        => $step,
            'maskedEmail' => $state['masked_email'] ?? null,
            'identifier'  => $state['identifier'] ?? old('identifier', old('email')),
            'resendWait'  => $resendWait,
        ]);
    }

    public function sendOtp(Request $request, string $portal)
    {
        $sessionKey = $this->sessionKey($portal);

        // Support both initial form submission and "Resend OTP"
        $isResend = $request->boolean('resend');
        $existingState = $request->session()->get($sessionKey, []);

        if ($portal === 'admin') {
            $emailInput = $isResend
                ? ($existingState['identifier'] ?? '')
                : trim((string) $request->input('email'));

            $request->merge(['email' => $emailInput]);
            $request->validate(['email' => 'required|email']);

            $user = Admin::where('email', $emailInput)->first();

            if (!$user) {
                return back()->with('error', 'No management account found with this email address.')->withInput();
            }

            if (!$user->is_active) {
                return back()->with('error', 'Your account is suspended. Please contact your Super Admin.')->withInput();
            }

            $userId     = $user->id;
            $userName   = $user->name;
            $targetMail = $user->email;
            $identifier = $user->email;
            $portalName = 'Management Portal';
        } else {
            $rawId = $isResend
                ? ($existingState['identifier'] ?? '')
                : trim((string) $request->input('identifier'));

            $request->merge(['identifier' => $rawId]);
            $request->validate(['identifier' => 'required|string|max:255']);

            $user = Employee::where('emp_id', strtoupper($rawId))
                ->orWhere('email', $rawId)
                ->first();

            if (!$user) {
                return back()->with('error', 'No employee account found matching that Employee ID or email.')->withInput();
            }

            if (!$user->is_active) {
                return back()->with('error', 'Your account is inactive or suspended. Please contact HR.')->withInput();
            }

            if (empty($user->email)) {
                return back()->with('error', 'No email address is registered on your profile. Please contact HR to update your email or reset your password.')->withInput();
            }

            $userId     = $user->id;
            $userName   = $user->emp_name;
            $targetMail = $user->email;
            $identifier = $rawId;
            $portalName = 'Employee Portal';
        }

        // Enforce 60-second resend cooldown
        $latestOtp = PasswordResetOtp::where('portal', $portal)
            ->where('user_id', $userId)
            ->latest()
            ->first();

        if ($latestOtp) {
            $elapsed = time() - $latestOtp->created_at->getTimestamp();
            if ($elapsed < self::RESEND_COOLDOWN_SECONDS) {
                $remaining = self::RESEND_COOLDOWN_SECONDS - $elapsed;
                return back()->with('error', "Please wait {$remaining} seconds before requesting another OTP.");
            }
        }

        // Clear any previous OTPs for this account
        PasswordResetOtp::where('portal', $portal)
            ->where('user_id', $userId)
            ->delete();

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $record = PasswordResetOtp::create([
            'portal'     => $portal,
            'user_id'    => $userId,
            'email'      => $targetMail,
            'otp_hash'   => Hash::make($otp),
            'attempts'   => 0,
            'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
        ]);

        try {
            Mail::to($targetMail)->send(
                new PasswordResetOtpMail($userName, $otp, $portalName, self::OTP_EXPIRY_MINUTES)
            );
        } catch (\Throwable $e) {
            $record->delete();
            Log::error('Password reset OTP email failed', [
                'portal' => $portal,
                'email'  => $targetMail,
                'error'  => $e->getMessage(),
            ]);

            return back()->with('error', 'Unable to send OTP email right now. Please check mail configuration or try again shortly.');
        }

        $maskedEmail = $this->maskEmail($targetMail);

        $request->session()->put($sessionKey, [
            'step'         => 2,
            'otp_id'       => $record->id,
            'masked_email' => $maskedEmail,
            'identifier'   => $identifier,
        ]);

        return redirect()
            ->route($portal === 'admin' ? 'admin.password.request' : 'employee.password.request')
            ->with('success', "A 6-digit OTP has been sent to {$maskedEmail}.");
    }

    public function verifyOtp(Request $request, string $portal)
    {
        $request->validate([
            'otp' => 'required|digits:6',
        ], [
            'otp.digits' => 'Please enter a valid 6-digit numeric OTP.',
        ]);

        $sessionKey = $this->sessionKey($portal);
        $state = $request->session()->get($sessionKey);

        if (empty($state['otp_id'])) {
            return redirect()
                ->route($portal === 'admin' ? 'admin.password.request' : 'employee.password.request')
                ->with('error', 'Your reset session expired. Please request a new OTP.');
        }

        $record = PasswordResetOtp::where('id', $state['otp_id'])
            ->where('portal', $portal)
            ->first();

        if (!$record || now()->gt($record->expires_at)) {
            $record?->delete();
            $request->session()->forget($sessionKey);

            return redirect()
                ->route($portal === 'admin' ? 'admin.password.request' : 'employee.password.request')
                ->with('error', 'OTP has expired. Please request a new one.');
        }

        if ($record->attempts >= self::MAX_OTP_ATTEMPTS) {
            $record->delete();
            $request->session()->forget($sessionKey);

            return redirect()
                ->route($portal === 'admin' ? 'admin.password.request' : 'employee.password.request')
                ->with('error', 'Too many invalid attempts. Please request a new OTP.');
        }

        if (!Hash::check($request->otp, $record->otp_hash)) {
            $record->increment('attempts');
            $remaining = self::MAX_OTP_ATTEMPTS - $record->attempts;

            if ($remaining <= 0) {
                $record->delete();
                $request->session()->forget($sessionKey);

                return redirect()
                    ->route($portal === 'admin' ? 'admin.password.request' : 'employee.password.request')
                    ->with('error', 'Too many invalid attempts. Please request a new OTP.');
            }

            return back()->with('error', "Invalid OTP. You have {$remaining} " . Str::plural('attempt', $remaining) . ' remaining.');
        }

        // OTP confirmed: generate server-side reset token and grant 15 minutes to submit new password
        $rawToken = Str::random(64);
        $record->update([
            'verified_at' => now(),
            'reset_token' => hash('sha256', $rawToken),
            'expires_at'  => now()->addMinutes(15),
        ]);

        $request->session()->put($sessionKey, array_merge($state, [
            'step'        => 3,
            'reset_token' => $rawToken,
        ]));

        return redirect()
            ->route($portal === 'admin' ? 'admin.password.request' : 'employee.password.request')
            ->with('success', 'OTP verified! Please set your new password.');
    }

    public function resetPassword(Request $request, string $portal)
    {
        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $sessionKey = $this->sessionKey($portal);
        $state = $request->session()->get($sessionKey);

        if (empty($state['otp_id']) || empty($state['reset_token']) || (int) ($state['step'] ?? 0) !== 3) {
            $request->session()->forget($sessionKey);

            return redirect()
                ->route($portal === 'admin' ? 'admin.password.request' : 'employee.password.request')
                ->with('error', 'Unauthorized or expired reset session. Please verify OTP again.');
        }

        $record = PasswordResetOtp::where('id', $state['otp_id'])
            ->where('portal', $portal)
            ->whereNotNull('verified_at')
            ->first();

        if (
            !$record ||
            now()->gt($record->expires_at) ||
            empty($record->reset_token) ||
            !hash_equals($record->reset_token, hash('sha256', $state['reset_token']))
        ) {
            $record?->delete();
            $request->session()->forget($sessionKey);

            return redirect()
                ->route($portal === 'admin' ? 'admin.password.request' : 'employee.password.request')
                ->with('error', 'Your OTP has . Please request a new OTP.');
        }

        $model = $portal === 'admin'
            ? Admin::find($record->user_id)
            : Employee::find($record->user_id);

        if (!$model || !$model->is_active) {
            $record->delete();
            $request->session()->forget($sessionKey);

            return redirect()
                ->route($portal === 'admin' ? 'admin.login' : 'login')
                ->with('error', 'Account is unavailable or suspended.');
        }

        $model->password = Hash::make($request->password);
        $model->setRememberToken(Str::random(60));
        $model->save();

        // Clean up OTP record and session
        $record->delete();
        $request->session()->forget($sessionKey);

        return redirect()
            ->route($portal === 'admin' ? 'admin.login' : 'login')
            ->with('success', 'Password changed successfully! You can now sign in with your new password.');
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = explode('@', $email);
        $visible = min(2, strlen($local));

        return substr($local, 0, $visible) . str_repeat('*', max(3, strlen($local) - $visible)) . '@' . $domain;
    }
}
