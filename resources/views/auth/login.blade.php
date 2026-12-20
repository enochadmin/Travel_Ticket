<x-auth-layout>
    <style>
        @keyframes eec-login-float-a {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-14px); }
        }
        @keyframes eec-login-float-b {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(14px); }
        }
        @keyframes eec-login-ring-cw {
            0% { transform: translate(-50%, -50%) rotateX(74deg) rotateZ(0deg); }
            100% { transform: translate(-50%, -50%) rotateX(74deg) rotateZ(360deg); }
        }
        @keyframes eec-login-ring-ccw {
            0% { transform: translate(-50%, -50%) rotateX(68deg) rotateY(-16deg) rotateZ(360deg); }
            100% { transform: translate(-50%, -50%) rotateX(68deg) rotateY(-16deg) rotateZ(0deg); }
        }
        .eec-login-float-a { animation: eec-login-float-a 7s ease-in-out infinite; }
        .eec-login-float-b { animation: eec-login-float-b 8.5s ease-in-out infinite; }
        .eec-login-ring-1 {
            position: absolute;
            left: 50%;
            top: 50%;
            width: 740px;
            height: 740px;
            border-radius: 9999px;
            border: 1.5px dashed rgba(13, 151, 161, 0.22);
            animation: eec-login-ring-cw 26s linear infinite;
            pointer-events: none;
        }
        .eec-login-ring-2 {
            position: absolute;
            left: 50%;
            top: 50%;
            width: 580px;
            height: 580px;
            border-radius: 9999px;
            border: 1.5px solid rgba(40, 174, 184, 0.20);
            animation: eec-login-ring-ccw 20s linear infinite;
            pointer-events: none;
        }
        .eec-login-stage {
            background: linear-gradient(135deg, #f4fbfb 0%, #edf8f9 55%, rgba(211, 238, 240, 0.9) 100%);
        }
        html.dark .eec-login-stage {
            background: radial-gradient(circle at 50% 38%, rgba(34, 193, 214, 0.16) 0%, #05161f 55%, #020b10 100%);
        }
        .eec-login-card {
            background-color: rgba(255, 255, 255, 0.96);
            border-color: #e2e8f0;
        }
        html.dark .eec-login-card {
            background-color: rgba(15, 23, 42, 0.92) !important;
            border-color: rgba(34, 193, 214, 0.22) !important;
            box-shadow: 0 28px 70px rgba(0, 0, 0, 0.65), inset 0 1px 0 rgba(34, 193, 214, 0.12);
        }
        html.dark .eec-login-card-footer {
            background-color: rgba(8, 20, 32, 0.85) !important;
            border-color: rgba(34, 193, 214, 0.16) !important;
        }
        @media (prefers-reduced-motion: reduce) {
            .eec-login-float-a,
            .eec-login-float-b,
            .eec-login-ring-1,
            .eec-login-ring-2 { animation: none !important; }
        }
    </style>

    <div class="eec-login-stage relative min-h-screen flex flex-col justify-between overflow-hidden px-4 py-8 sm:px-6 lg:px-8 transition-colors duration-200" style="perspective: 1200px;">

        <!-- Top-right Theme Toggle -->
        <div class="absolute top-5 right-5 z-30">
            <button type="button" id="loginThemeToggle"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full border border-slate-200 dark:border-cyan-500/30 bg-white/85 dark:bg-slate-900/80 text-slate-700 dark:text-cyan-100 text-xs font-semibold shadow-sm backdrop-blur-md hover:border-cyan-500 transition"
                aria-label="Toggle dark mode">
                <svg class="w-4 h-4 hidden dark:inline text-amber-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="4"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                </svg>
                <svg class="w-4 h-4 inline dark:hidden text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>
                </svg>
                <span class="dark:hidden">Dark</span>
                <span class="hidden dark:inline">Light</span>
            </button>
        </div>

        <!-- Ambient Teal & Cyan Aura -->
        <div class="pointer-events-none absolute inset-0" style="background: radial-gradient(circle at 50% 48%, rgba(40, 174, 184, 0.16) 0%, rgba(237, 248, 249, 0) 64%);"></div>
        <div class="pointer-events-none absolute -top-28 -left-24 h-96 w-96 rounded-full bg-[#75c4ca]/25 dark:bg-cyan-500/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-28 -right-24 h-96 w-96 rounded-full bg-[#28aeb8]/20 dark:bg-teal-500/10 blur-3xl"></div>

        <!-- Blueprint Grid + Floating Stepped-E Silhouettes -->
        <svg class="pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 1200 800" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <defs>
                <pattern id="eec-login-grid" width="48" height="48" patternUnits="userSpaceOnUse">
                    <path d="M48 0H0V48" stroke="#0d97a1" stroke-width="0.75" opacity="0.14"/>
                </pattern>
            </defs>
            <rect width="1200" height="800" fill="url(#eec-login-grid)"/>
            <g class="eec-login-float-a" stroke="#0d97a1" stroke-width="18" stroke-linecap="round" stroke-linejoin="round" opacity="0.08">
                <path d="M95 190H205V260H125V340H225V410H125V490H205V560H95"/>
                <path d="M15 260H95M15 410H95M15 560H95"/>
            </g>
            <g class="eec-login-float-b" stroke="#28aeb8" stroke-width="18" stroke-linecap="round" stroke-linejoin="round" opacity="0.09">
                <path d="M995 230H1105V300H1025V380H1125V450H1025V530H1105V600H995"/>
                <path d="M915 300H995M915 450H995M915 600H995"/>
            </g>
        </svg>

        <!-- 3D Orbital Rings -->
        <div class="eec-login-ring-1">
            <span class="absolute -top-1.5 left-1/2 -ml-1.5 h-3 w-3 rounded-full bg-[#28aeb8] shadow-[0_0_12px_rgba(40,174,184,0.8)]"></span>
        </div>
        <div class="eec-login-ring-2">
            <span class="absolute -top-1 left-1/2 -ml-1 h-2.5 w-2.5 rounded-full bg-[#08555c] shadow-[0_0_10px_rgba(8,85,92,0.5)]"></span>
        </div>

        <main class="relative z-10 my-auto py-8 flex items-center justify-center">
            <div class="w-full max-w-md sm:max-w-lg">

            <div class="text-center mb-8 sm:mb-10">
                <div class="flex justify-center items-center mb-5 sm:mb-6">
                    <img
                        src="{{ asset('images/eec-logo.png') }}"
                        alt="EEC Travel Logo"
                        class="h-16 sm:h-20 w-auto max-w-[180px] sm:max-w-[220px] object-contain drop-shadow-md"
                    >
                </div>

                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-slate-100 mb-2">
                    Ethiopian Engineering Corporation
                </h1>
                <p class="text-slate-600 dark:text-slate-300 text-base sm:text-lg font-light">
                    Travel Requests & Approvals
                </p>
            </div>

            <x-auth-session-status class="mb-6 text-center text-emerald-600 dark:text-emerald-400 text-sm font-medium" :status="session('status')" />

            <div class="eec-login-card rounded-3xl shadow-2xl border overflow-hidden backdrop-blur-xl">
                <div class="px-6 sm:px-10 pt-8 sm:pt-10 pb-10 sm:pb-12">
                    <form method="POST" action="{{ route('login') }}" class="space-y-6 sm:space-y-7">
                        @csrf

                        <div>
                            <x-input-label for="email" :value="__('Email address')" class="text-slate-700 dark:text-slate-200 font-semibold text-base" />
                            <x-text-input
                                id="email"
                                class="block mt-3 w-full bg-white dark:bg-slate-800/90 border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:border-sky-500 focus:ring-sky-500 rounded-2xl py-3.5 sm:py-4 px-5 text-base shadow-sm transition-all duration-200"
                                type="email"
                                name="email"
                                :value="old('email')"
                                required
                                autofocus
                                autocomplete="username"
                            />
                            <x-input-error :messages="$errors->get('email')" class="mt-2 text-red-600 dark:text-red-400 text-sm" />
                        </div>

                        <div>
                            <x-input-label for="password" :value="__('Password')" class="text-slate-700 dark:text-slate-200 font-semibold text-base" />
                            <div class="mt-3 flex items-stretch gap-2 sm:gap-3">
                                <x-text-input
                                    id="password"
                                    class="block w-full min-w-0 bg-white dark:bg-slate-800/90 border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:border-sky-500 focus:ring-sky-500 rounded-2xl py-3.5 sm:py-4 px-5 text-base shadow-sm transition-all duration-200"
                                    type="password"
                                    name="password"
                                    required
                                    autocomplete="current-password"
                                />
                                <button type="button" id="toggle-password"
                                    class="flex-shrink-0 inline-flex items-center justify-center px-3.5 sm:px-4 rounded-2xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-400 dark:text-slate-300 hover:text-sky-600 dark:hover:text-cyan-400 hover:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-500/40 transition"
                                    aria-label="Show password"
                                    title="Show password">
                                    <svg id="eye-icon" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg id="eye-off-icon" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                    </svg>
                                </button>
                            </div>
                            <x-input-error :messages="$errors->get('password')" class="mt-2 text-red-600 text-sm" />
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <label for="remember_me" class="flex items-center cursor-pointer group">
                                <input
                                    id="remember_me"
                                    type="checkbox"
                                    class="w-5 h-5 rounded border-slate-300 text-sky-600 focus:ring-sky-500 transition-colors"
                                    name="remember"
                                >
                                <span class="ml-3 text-sm sm:text-base text-slate-600 dark:text-slate-300 group-hover:text-slate-700 dark:group-hover:text-slate-100 transition-colors">
                                    {{ __('Remember me') }}
                                </span>
                            </label>

                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}"
                                   class="text-sm sm:text-base font-medium text-sky-600 dark:text-cyan-400 hover:text-sky-700 dark:hover:text-cyan-300 transition-colors">
                                    {{ __('Forgot password?') }}
                                </a>
                            @endif
                        </div>

                        <div>
                            <x-primary-button class="w-full py-4 text-base sm:text-lg font-bold rounded-2xl bg-gradient-to-r from-sky-600 to-sky-500 hover:from-sky-500 hover:to-sky-400 shadow-lg shadow-sky-500/25 hover:shadow-xl hover:shadow-sky-500/30 active:scale-[0.985] transition-all duration-200">
                                {{ __('Sign in') }}
                            </x-primary-button>
                        </div>
                    </form>

                    <script>
                        (function () {
                            const toggle = document.getElementById('toggle-password');
                            const input = document.getElementById('password');
                            const eye = document.getElementById('eye-icon');
                            const eyeOff = document.getElementById('eye-off-icon');

                            if (!toggle || !input) {
                                return;
                            }

                            toggle.addEventListener('click', () => {
                                const show = input.type === 'password';
                                input.type = show ? 'text' : 'password';
                                eye.classList.toggle('hidden', show);
                                eyeOff.classList.toggle('hidden', !show);
                                toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                                toggle.setAttribute('title', show ? 'Hide password' : 'Show password');
                                input.focus();
                            });
                            const themeBtn = document.getElementById('loginThemeToggle');
                            if (themeBtn) {
                                themeBtn.addEventListener('click', () => {
                                    const isDark = document.documentElement.classList.toggle('dark');
                                    localStorage.setItem('theme', isDark ? 'dark' : 'light');
                                });
                            }
                        })();
                    </script>
                </div>

                <div class="eec-login-card-footer bg-slate-50 border-t border-slate-200 px-6 sm:px-10 py-4 sm:py-5 text-center space-y-2">
                    <p class="text-sm text-slate-600 dark:text-slate-300 font-medium">
                        Secure access for EEC team members
                    </p>
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        Need an account?
                        <a href="{{ route('register') }}" class="font-semibold text-sky-600 dark:text-cyan-400 hover:text-sky-700 dark:hover:text-cyan-300">
                            Request access
                        </a>
                    </p>
                    @if(file_exists(public_path('downloads/eec-travelpass.apk')) || file_exists(public_path('downloads/eec-travelpass.ipa')) || filled(config('travel.ios_app_url')))
                        <div class="text-xs text-slate-500 dark:text-slate-400 pt-1 flex flex-wrap items-center justify-center gap-3">
                            <span>Mobile App:</span>
                            @if(file_exists(public_path('downloads/eec-travelpass.apk')))
                                <a href="{{ route('app.download', ['platform' => 'android']) }}"
                                   class="font-semibold text-[#084c57] dark:text-cyan-300 hover:underline">
                                    Android (.apk)
                                </a>
                            @endif
                            @if(filled(config('travel.ios_app_url')))
                                <a href="{{ config('travel.ios_app_url') }}"
                                   class="font-semibold text-sky-600 dark:text-cyan-300 hover:underline">
                                    iPhone / iPad (iOS)
                                </a>
                            @elseif(file_exists(public_path('downloads/eec-travelpass.ipa')))
                                <a href="itms-services://?action=download-manifest&url={{ urlencode(route('app.ios-manifest')) }}"
                                   class="font-semibold text-sky-600 dark:text-cyan-300 hover:underline">
                                    iPhone / iPad (iOS)
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <div class="mt-8 text-center text-sm text-slate-500 dark:text-slate-400">
                © {{ date('Y') }} EEC Travel • All Rights Reserved
            </div>
            </div>
        </main>
    </div>
</x-auth-layout>
