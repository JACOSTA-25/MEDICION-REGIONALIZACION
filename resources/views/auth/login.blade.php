<x-guest-layout>
    @if ($errors->has('login'))
        <div x-data="{ open: true }" x-show="open" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/55 px-6" x-cloak>
            <div class="w-full max-w-sm p-6 text-center" style="border-radius:1.25rem;background:#fff;border:1px solid #d3e5e9;box-shadow:0 30px 90px -35px rgba(2,12,18,0.95);">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl shadow-sm" style="background:#fbecea;color:#cc5e50;">
                    <span class="text-2xl font-black">!</span>
                </div>

                <h2 class="mt-5 text-xl font-black tracking-tight text-slate-950">Acceso no válido</h2>
                <p class="mt-3 text-sm leading-6 text-slate-600">{{ $errors->first('login') }}</p>

                <button
                    type="button"
                    class="ug-btn mt-6"
                    @click="open = false"
                >
                    Entendido
                </button>
            </div>
        </div>
    @endif

    <div class="flex flex-col gap-6">
        <div>
            <p class="ug-eyebrow">Acceso funcionarios</p>
            <h2 class="ug-title">Inicia sesión</h2>
            <p class="ug-sub">Ingresa con tu usuario y contraseña institucional.</p>
        </div>

        <x-auth-session-status class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700" :status="session('status')" />

        <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-5">
            @csrf

            <div>
                <label for="username" class="ug-label">Usuario institucional</label>
                <div class="ug-input-wrap">
                    <svg class="ug-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 20c1.5-4 4.5-6 8-6s6.5 2 8 6" stroke-linecap="round"/>
                    </svg>
                    <input
                        id="username"
                        class="ug-input"
                        type="text"
                        name="username"
                        value="{{ old('username') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Ej: admisionesmaicao"
                    >
                </div>
                <x-input-error :messages="$errors->get('username')" class="ug-error" />
            </div>

            <div x-data="{ showPassword: false }">
                <label for="password" class="ug-label">Contraseña</label>
                <div class="ug-input-wrap">
                    <svg class="ug-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <rect x="4.5" y="10.5" width="15" height="10" rx="2"/>
                        <path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>
                    </svg>
                    <input
                        id="password"
                        class="ug-input has-toggle"
                        type="password"
                        x-bind:type="showPassword ? 'text' : 'password'"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="Ingresa tu contraseña"
                    >

                    <button
                        type="button"
                        class="ug-toggle"
                        @click="showPassword = !showPassword"
                        aria-label="Mostrar u ocultar contraseña"
                        x-bind:aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                    >
                        <svg x-show="!showPassword" viewBox="0 0 24 24" fill="none" class="h-5 w-5" aria-hidden="true">
                            <path d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12s-3.5 6.75-9.75 6.75S2.25 12 2.25 12Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/>
                        </svg>

                        <svg x-show="showPassword" viewBox="0 0 24 24" fill="none" class="h-5 w-5" aria-hidden="true" style="display: none;">
                            <path d="M3 3l18 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            <path d="M10.58 10.58A2 2 0 0 0 10 12a2 2 0 0 0 3.42 1.42" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M9.88 5.08A10.94 10.94 0 0 1 12 4.88c6.25 0 9.75 7.12 9.75 7.12a15.71 15.71 0 0 1-4.04 4.88" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M6.69 6.69C4.27 8.07 2.75 12 2.75 12a15.83 15.83 0 0 0 6.75 6.24A10.3 10.3 0 0 0 12 18.88c1.04 0 2.04-.14 3-.4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
                <x-input-error :messages="$errors->get('password')" class="ug-error" />
            </div>

            <label for="remember_me" class="ug-check">
                <input id="remember_me" type="checkbox" name="remember">
                <span>Recordarme</span>
            </label>

            <button type="submit" class="ug-btn">
                Iniciar sesión
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </form>

        <div class="ug-secure">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6l7-3Z"/>
                <path d="M9 12l2 2 4-4" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Conexión segura. La sesión se cierra tras 10 minutos de inactividad.</span>
        </div>
    </div>
</x-guest-layout>
