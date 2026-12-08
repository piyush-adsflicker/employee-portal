<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | {{ $isAdmin ? 'Management Portal' : 'Employee Portal' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

@php
    $accentBg = $isAdmin ? 'bg-indigo-600' : 'bg-teal-600';
    $accentHover = $isAdmin ? 'hover:bg-indigo-700' : 'hover:bg-teal-700';
    $accentShadow = $isAdmin ? 'shadow-indigo-200' : 'shadow-teal-200';
    $accentRing = $isAdmin ? 'focus:ring-indigo-500' : 'focus:ring-teal-500';
    $accentText = $isAdmin ? 'text-indigo-600' : 'text-teal-600';
    $accentTextHover = $isAdmin ? 'hover:text-indigo-600' : 'hover:text-teal-600';
    $swalColor = $isAdmin ? '#4f46e5' : '#0d9488';

    $routePrefix = $isAdmin ? 'admin.password.' : 'employee.password.';
    $loginRoute = $isAdmin ? route('admin.login') : route('login');
@endphp

<body class="bg-slate-50 flex items-center justify-center min-h-screen p-4 text-slate-800">

    <div class="bg-white p-7 sm:p-9 rounded-2xl shadow-xl w-full max-w-md border border-slate-100">

        <!-- Header -->
        <div class="text-center mb-6">
            <div
                class="w-14 h-14 {{ $accentBg }} text-white rounded-xl flex items-center justify-center mx-auto mb-3.5 shadow-lg {{ $accentShadow }}">
                <i
                    class="fa-solid {{ $step === 1 ? 'fa-key' : ($step === 2 ? 'fa-shield-halved' : 'fa-lock-open') }} text-2xl"></i>
            </div>
            <h2 class="text-2xl font-bold text-slate-900">
                @if ($step === 1)
                    Forgot Password
                @elseif ($step === 2)
                    Verify OTP
                @else
                    Set New Password
                @endif
            </h2>
            <p class="text-slate-500 text-sm mt-1">
                @if ($step === 1)
                    {{ $isAdmin ? 'Enter your work email to receive a 6-digit OTP' : 'Enter your Employee ID or registered email to receive an OTP' }}
                @elseif ($step === 2)
                    Enter the 6-digit OTP sent to <strong class="text-slate-700">{{ $maskedEmail }}</strong>
                @else
                    Choose a strong new password for your account
                @endif
            </p>
        </div>

        <!-- Stepper Indicator -->
        <div class="flex items-center justify-between mb-6 px-2">
            @foreach ([1 => 'Account', 2 => 'Verify OTP', 3 => 'Reset'] as $num => $label)
                <div class="flex items-center gap-1.5">
                    <span
                        class="w-6 h-6 rounded-full text-xs font-bold flex items-center justify-center {{ $step >= $num ? $accentBg . ' text-white' : 'bg-slate-100 text-slate-400' }}">
                        @if ($step > $num)
                            <i class="fa-solid fa-check text-[10px]"></i>
                        @else
                            {{ $num }}
                        @endif
                    </span>
                    <span
                        class="text-xs font-semibold {{ $step >= $num ? 'text-slate-800' : 'text-slate-400' }}">{{ $label }}</span>
                </div>
                @if ($num < 3)
                    <div class="flex-1 h-0.5 mx-2 {{ $step > $num ? $accentBg : 'bg-slate-200' }}"></div>
                @endif
            @endforeach
        </div>

        <!-- STEP 1: REQUEST OTP -->
        @if ($step === 1)
            <form action="{{ route($routePrefix . 'send-otp') }}" method="POST" class="space-y-4">
                @csrf

                @if ($isAdmin)
                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-1.5" for="email">Work Email
                            Address</label>
                        <div class="relative">
                            <i class="fa-solid fa-envelope absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="email" name="email" id="email" required
                                value="{{ old('email', $identifier) }}" placeholder="Enter your work email"
                                class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-2 {{ $accentRing }} text-sm">
                        </div>
                    </div>
                @else
                    <div>
                        <label class="block text-slate-700 text-sm font-semibold mb-1.5" for="identifier">Employee ID or
                            Email</label>
                        <div class="relative">
                            <i class="fa-solid fa-id-badge absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" name="identifier" id="identifier" required
                                value="{{ old('identifier', $identifier) }}"
                                placeholder="e.g. EMP-001 or name@company.com"
                                class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-2 {{ $accentRing }} text-sm">
                        </div>
                    </div>
                @endif

                <button type="submit" data-loading-text="Sending OTP..."
                    class="w-full {{ $accentBg }} {{ $accentHover }} text-white font-semibold py-2.5 px-4 rounded-lg transition-all shadow-md flex items-center justify-center gap-2 text-sm">
                    <span>Send OTP</span>
                    <i class="fa-solid fa-paper-plane text-xs"></i>
                </button>
            </form>
        @endif

        <!-- STEP 2: VERIFY OTP -->
        @if ($step === 2)
            <form action="{{ route($routePrefix . 'verify-otp') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-slate-700 text-sm font-semibold mb-1.5 text-center" for="otp">6-Digit
                        OTP Code</label>
                    <input type="text" name="otp" id="otp" required inputmode="numeric" pattern="[0-9]{6}"
                        maxlength="6" autocomplete="one-time-code" placeholder="------"
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 {{ $accentRing }} text-center font-mono text-2xl font-extrabold tracking-[0.5em]">
                    <p class="text-[11px] text-slate-400 text-center mt-1.5">Code expires in 10 minutes.</p>
                </div>

                <button type="submit" data-loading-text="Verifying..."
                    class="w-full {{ $accentBg }} {{ $accentHover }} text-white font-semibold py-2.5 px-4 rounded-lg transition-all shadow-md flex items-center justify-center gap-2 text-sm">
                    <span>Verify OTP</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </button>
            </form>

            <!-- Resend OTP & Change Account Controls -->
            <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                <a href="{{ route($routePrefix . 'request', ['reset' => 1]) }}"
                    class="text-slate-500 {{ $accentTextHover }} font-semibold">
                    <i class="fa-solid fa-rotate-left mr-1"></i> Change Account
                </a>

                <form action="{{ route($routePrefix . 'send-otp') }}" method="POST" id="resendForm">
                    @csrf
                    <input type="hidden" name="resend" value="1">
                    <button type="submit" id="resendBtn" data-loading-text="Sending..."
                        class="font-bold {{ $accentText }} hover:underline disabled:text-slate-400 disabled:no-underline disabled:cursor-not-allowed"
                        {{ $resendWait > 0 ? 'disabled' : '' }}>
                        @if ($resendWait > 0)
                            Resend OTP in <span id="resendTimer">{{ $resendWait }}</span>s
                        @else
                            Resend OTP
                        @endif
                    </button>
                </form>
            </div>
        @endif

        <!-- STEP 3: SET NEW PASSWORD -->
        @if ($step === 3)
            <form action="{{ route($routePrefix . 'reset') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-slate-700 text-sm font-semibold mb-1.5" for="new_password">New
                        Password</label>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="password" name="password" id="new_password" required minlength="8"
                            placeholder="Minimum 8 characters"
                            class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-2 {{ $accentRing }} text-sm">
                        <button type="button" onclick="toggleField('new_password', 'eye1')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 {{ $accentTextHover }}">
                            <i class="fa-solid fa-eye" id="eye1"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-slate-700 text-sm font-semibold mb-1.5" for="confirm_password">Confirm New
                        Password</label>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="password" name="password_confirmation" id="confirm_password" required
                            minlength="8" placeholder="Re-enter your new password"
                            class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-2 {{ $accentRing }} text-sm">
                        <button type="button" onclick="toggleField('confirm_password', 'eye2')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 {{ $accentTextHover }}">
                            <i class="fa-solid fa-eye" id="eye2"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" data-loading-text="Updating..."
                    class="w-full {{ $accentBg }} {{ $accentHover }} text-white font-semibold py-2.5 px-4 rounded-lg transition-all shadow-md flex items-center justify-center gap-2 text-sm">
                    <i class="fa-solid fa-check"></i>
                    <span>Update Password</span>
                </button>
            </form>
        @endif

        <div class="mt-6 text-center">
            <a href="{{ $loginRoute }}"
                class="text-sm text-slate-500 {{ $accentTextHover }} transition-colors font-medium">
                <i class="fa-solid fa-arrow-left text-xs mr-1"></i> Back to Sign In
            </a>
        </div>
    </div>

    <script>
        // Numeric-only sanitizer for OTP input
        const otpInput = document.getElementById('otp');
        if (otpInput) {
            otpInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
            });
            otpInput.focus();
        }

        // Resend countdown timer
        const resendBtn = document.getElementById('resendBtn');
        const resendTimer = document.getElementById('resendTimer');
        if (resendBtn && resendTimer) {
            let seconds = parseInt(resendTimer.textContent, 10) || 0;
            const interval = setInterval(() => {
                seconds--;
                if (seconds <= 0) {
                    clearInterval(interval);
                    resendBtn.disabled = false;
                    resendBtn.textContent = 'Resend OTP';
                } else {
                    resendTimer.textContent = seconds;
                }
            }, 1000);
        }

        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                if (this.dataset.submitting === 'true') {
                    e.preventDefault();
                    return;
                }
                this.dataset.submitting = 'true';

                const btn = this.querySelector('button[type="submit"]');
                if (btn) {
                    btn.disabled = true;
                    btn.classList.add('opacity-70', 'cursor-not-allowed');
                    const loadingText = btn.getAttribute('data-loading-text') || 'Please wait...';
                    btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin mr-1"></i> ${loadingText}`;
                }
            });
        });

        function toggleField(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (!input || !icon) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        }
    </script>

    @if ($errors->any())
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Validation Error',
                text: '{{ $errors->first() }}',
                confirmButtonColor: '{{ $swalColor }}',
                heightAuto: false,
                customClass: {
                    popup: 'rounded-2xl'
                }
            });
        </script>
    @endif

    @if (session('error'))
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Unable to Proceed',
                text: "{{ session('error') }}",
                confirmButtonColor: '{{ $swalColor }}',
                heightAuto: false,
                customClass: {
                    popup: 'rounded-2xl'
                }
            });
        </script>
    @endif

    @if (session('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Done!',
                text: "{{ session('success') }}",
                confirmButtonColor: '{{ $swalColor }}',
                timer: 3500,
                timerProgressBar: true,
                heightAuto: false,
                customClass: {
                    popup: 'rounded-2xl'
                }
            });
        </script>
    @endif
</body>

</html>