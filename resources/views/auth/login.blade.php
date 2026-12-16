<x-guest-layout>
    <x-auth-session-status class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2" :status="session('status')" />

    <div class="mb-5">
        <h1 class="text-xl font-bold tracking-tight text-slate-900">{{ __('Entrar') }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ __('Acesse sua conta para continuar participando dos bingos.') }}</p>
    </div>

    <form method="POST" action="{{ route('login') }}" data-auth-form>
        @csrf

        <div>
            <x-input-label for="email" :value="__('E-mail')" />
            <div class="relative mt-1 block w-full">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 6.75A2.25 2.25 0 015.25 4.5h13.5A2.25 2.25 0 0121 6.75v10.5a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 17.25V6.75zM3.75 6l8.25 6 8.25-6" />
                    </svg>
                </span>
                <x-text-input
                    id="email"
                    class="block w-full pl-10 {{ $errors->has('email') ? 'border-red-300 focus:border-red-500 focus:ring-red-500' : '' }}"
                    type="email"
                    name="email"
                    :value="old('email')"
                    required
                    autofocus
                    autocomplete="username"
                    aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                />
            </div>
            <x-input-error id="email-error" :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-5">
            <x-input-label for="password" :value="__('Senha')" />
            <div class="relative mt-1 block w-full">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 00-9 0v3.75M6.75 10.5h10.5A2.25 2.25 0 0119.5 12.75v6A2.25 2.25 0 0117.25 21H6.75a2.25 2.25 0 01-2.25-2.25v-6a2.25 2.25 0 012.25-2.25zM12 14.25v3" />
                    </svg>
                </span>
                <x-text-input
                    id="password"
                    class="block w-full pl-10 pr-12 {{ $errors->has('password') ? 'border-red-300 focus:border-red-500 focus:ring-red-500' : '' }}"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                />
                <button
                    type="button"
                    class="absolute inset-y-0 right-0 flex items-center rounded-md px-3 text-slate-500 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"
                    data-password-toggle="password"
                    data-show-label="{{ __('Mostrar senha') }}"
                    data-hide-label="{{ __('Ocultar senha') }}"
                    aria-controls="password"
                    aria-label="{{ __('Mostrar senha') }}"
                    aria-pressed="false"
                >
                    <svg data-eye-open class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <svg data-eye-closed class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.585 10.585a2 2 0 002.83 2.83M9.88 5.09A10.94 10.94 0 0112 4.875c5.15 0 9.375 4.125 10.5 7.125a11.8 11.8 0 01-3.1 4.42M6.23 6.23C3.83 7.62 2.25 9.81 1.5 12c1.125 3 5.35 7.125 10.5 7.125a10.9 10.9 0 004.1-.79" />
                    </svg>
                </button>
            </div>
            <x-input-error id="password-error" :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-x-1 gap-y-2">
            <label for="remember" class="inline-flex cursor-pointer items-center gap-2">
                <input id="remember" type="checkbox" class="rounded border-slate-300 text-amber-500 shadow-sm focus:ring-amber-500" name="remember">
                <span class="text-[13px] text-slate-600 sm:text-sm">{{ __('Lembrar de mim') }}</span>
            </label>
            @if (Route::has('password.request'))
                <a class="rounded-md text-[13px] text-slate-600 underline decoration-slate-300 underline-offset-4 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 sm:text-sm" href="{{ route('password.request') }}">
                    {{ __('Esqueceu a senha?') }}
                </a>
            @endif
        </div>

        <div class="mt-6 flex flex-col gap-4">
            <x-primary-button id="login-button" class="w-full" size="lg" type="submit" data-loading-button>
                {{ __('Entrar') }}
            </x-primary-button>

            @if (Route::has('register'))
                <div class="text-center">
                    <a class="rounded-md text-sm font-medium text-slate-700 underline decoration-amber-500 underline-offset-4 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500" href="{{ route('register') }}">
                        {{ __('Criar uma conta') }}
                    </a>
                </div>
            @endif
        </div>
    </form>
</x-guest-layout>
