<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login C-AJI — Counseling Administration Journaling of Intelligence</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="relative min-h-full font-sans text-slate-800 antialiased flex items-center justify-center p-4 sm:p-6 selection:bg-sky-500 selection:text-white">
    <!-- Full-Viewport Translucent Building Background -->
    <div class="fixed inset-0 z-0 overflow-hidden bg-slate-950">
        <img src="{{ asset('images/login-building-bg.jpg') }}?v={{ @filemtime(public_path('images/login-building-bg.jpg')) ?: 1 }}"
             alt=""
             aria-hidden="true"
             class="h-full w-full object-cover object-center opacity-55 scale-[1.01]">
        <div class="absolute inset-0 bg-gradient-to-br from-slate-950/40 via-sky-950/20 to-slate-950/50"></div>
    </div>

    <main class="relative z-10 w-full max-w-3xl flex flex-col items-center">
        <!-- Logo & Application Name blended directly over the building background -->
        <div class="text-center mb-8 px-2">
            <img src="{{ asset('images/logo-stin.png') }}"
                 alt="Logo Sekolah Tinggi Intelijen Negara (STIN)"
                 class="w-28 h-28 sm:w-32 sm:h-32 object-contain mx-auto drop-shadow-[0_12px_28px_rgba(0,0,0,0.65)]">

            <h1 class="mt-5 text-4xl sm:text-5xl font-extrabold tracking-tight text-white whitespace-nowrap drop-shadow-[0_3px_14px_rgba(0,0,0,0.55)]">
                C-AJI
            </h1>
            <p class="mt-2.5 text-base sm:text-xl font-bold tracking-wide text-white sm:whitespace-nowrap drop-shadow-[0_2px_12px_rgba(0,0,0,0.75)]">
                Counseling Administration Journaling of Intelligence
            </p>
        </div>

        <!-- Minimal Login Card: NIP, Password, LOGIN -->
        @php
            $showSuperAdminDemoAutofill = app()->environment('local');
            $demoSuperAdminNip = '198001012005011001';
            $demoSuperAdminPassword = 'password';
            $prefilledNip = old('nip', $showSuperAdminDemoAutofill ? $demoSuperAdminNip : '');
            $prefilledPassword = ($showSuperAdminDemoAutofill && (! old('nip') || old('nip') === $demoSuperAdminNip))
                ? $demoSuperAdminPassword
                : '';
        @endphp
        <div class="w-full max-w-[410px] bg-white/95 backdrop-blur-md rounded-2xl shadow-[0_25px_65px_-15px_rgba(2,6,23,0.75)] ring-1 ring-white/25 overflow-hidden">
            <div class="h-1 w-full bg-gradient-to-r from-sky-800 via-sky-500 to-blue-700"></div>

            <div class="px-7 py-7 sm:px-8 sm:py-8">
                @if (session('success'))
                    <div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-3 text-xs font-medium text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-3 text-xs font-medium text-rose-800 space-y-1">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('login.submit') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="nip" class="block text-xs font-semibold text-slate-700 mb-1.5">NIP</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                </svg>
                            </span>
                            <input type="text"
                                   name="nip"
                                   id="nip"
                                   required
                                   autofocus
                                   autocomplete="username"
                                   value="{{ $prefilledNip }}"
                                   placeholder="Masukkan NIP"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50/70 pl-10 pr-4 py-2.5 text-sm font-mono text-slate-900 placeholder:font-sans placeholder:text-slate-400 focus:bg-white focus:border-sky-600 focus:outline-none focus:ring-4 focus:ring-sky-600/10 transition">
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                </svg>
                            </span>
                            <input type="password"
                                   name="password"
                                   id="password"
                                   required
                                   value="{{ $prefilledPassword }}"
                                   autocomplete="current-password"
                                   placeholder="Masukkan password"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50/70 pl-10 pr-11 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-sky-600 focus:outline-none focus:ring-4 focus:ring-sky-600/10 transition">
                            <button type="button"
                                    id="toggle-password"
                                    aria-label="Tampilkan atau sembunyikan password"
                                    class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 hover:text-slate-600 transition-colors cursor-pointer">
                                <svg id="icon-eye" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                                <svg id="icon-eye-off" class="w-4 h-4 hidden" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="pt-2 space-y-2.5">
                        <button type="submit"
                                class="w-full inline-flex items-center justify-center rounded-xl bg-sky-700 px-5 py-2.5 text-sm font-bold tracking-wider uppercase text-white shadow-lg shadow-sky-900/25 hover:bg-sky-600 active:bg-sky-800 transition-colors cursor-pointer">
                            LOGIN
                        </button>

                        @if ($showSuperAdminDemoAutofill)
                            <button type="button"
                                    id="btn-autofill-super-admin"
                                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl border border-sky-200 bg-sky-50/80 px-4 py-2 text-xs font-semibold text-sky-800 hover:bg-sky-100 transition-colors cursor-pointer">
                                <span>Auto-fill Demo Super Admin</span>
                                <span class="font-mono text-[11px] text-sky-700">({{ $demoSuperAdminNip }})</span>
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <p class="mt-6 text-center text-[11px] font-medium text-slate-300/80 tracking-wide drop-shadow-xs">
            &copy; {{ date('Y') }} Sekolah Tinggi Intelijen Negara
        </p>
    </main>

    <script>
        const togglePasswordBtn = document.getElementById('toggle-password');
        const passwordInput = document.getElementById('password');
        const iconEye = document.getElementById('icon-eye');
        const iconEyeOff = document.getElementById('icon-eye-off');

        togglePasswordBtn.addEventListener('click', function () {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            iconEye.classList.toggle('hidden', isHidden);
            iconEyeOff.classList.toggle('hidden', !isHidden);
        });
        @if ($showSuperAdminDemoAutofill)

        const nipInput = document.getElementById('nip');
        const autofillSuperAdminBtn = document.getElementById('btn-autofill-super-admin');

        if (autofillSuperAdminBtn && nipInput && passwordInput) {
            autofillSuperAdminBtn.addEventListener('click', function () {
                nipInput.value = '{{ $demoSuperAdminNip }}';
                passwordInput.value = '{{ $demoSuperAdminPassword }}';
            });
        }
        @endif
    </script>
</body>
</html>
