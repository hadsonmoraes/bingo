<x-guest-layout>
    <div class="mb-5">
        <h1 class="text-xl font-bold tracking-tight text-slate-900">{{ __('Criar sua conta') }}</h1>
        <p class="mt-1 text-sm leading-6 text-slate-600">
            {{ __('Cadastre-se para participar dos bingos e acompanhar suas partidas.') }}
        </p>
    </div>

    <x-auth-session-status class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2" :status="session('status')" />

    <form method="POST" action="{{ route('register') }}" data-auth-form>
        @csrf

        <div>
            <x-input-label for="name" :value="__('Nome completo')" />
            <x-text-input
                id="name"
                class="mt-1 block w-full {{ $errors->has('name') ? 'border-red-300 focus:border-red-500 focus:ring-red-500' : '' }}"
                type="text"
                name="name"
                :value="old('name')"
                required
                autofocus
                autocomplete="name"
                aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
            />
            <x-input-error id="name-error" :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="mt-4">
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
                    autocomplete="username"
                    aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                />
            </div>
            <x-input-error id="email-error" :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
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
                    autocomplete="new-password"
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

        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirmar senha')" />
            <div class="relative mt-1 block w-full">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 00-9 0v3.75M6.75 10.5h10.5A2.25 2.25 0 0119.5 12.75v6A2.25 2.25 0 0117.25 21H6.75a2.25 2.25 0 01-2.25-2.25v-6a2.25 2.25 0 012.25-2.25zM12 14.25v3" />
                    </svg>
                </span>
                <x-text-input
                    id="password_confirmation"
                    class="block w-full pl-10 pr-12 {{ $errors->has('password_confirmation') ? 'border-red-300 focus:border-red-500 focus:ring-red-500' : '' }}"
                    type="password"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                />
                <button
                    type="button"
                    class="absolute inset-y-0 right-0 flex items-center rounded-md px-3 text-slate-500 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"
                    data-password-toggle="password_confirmation"
                    data-show-label="{{ __('Mostrar senha') }}"
                    data-hide-label="{{ __('Ocultar senha') }}"
                    aria-controls="password_confirmation"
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
            <x-input-error id="password-confirmation-error" :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="mt-6 flex flex-col-reverse items-stretch gap-4 sm:flex-row sm:items-center sm:justify-between">
            <a class="rounded-md text-center text-sm text-slate-600 underline decoration-slate-300 underline-offset-4 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500" href="{{ route('login') }}">
                {{ __('Já possui uma conta? Entrar') }}
            </a>

            <x-primary-button id="register-button" class="w-full sm:w-auto" size="lg" type="submit" data-loading-button>
                {{ __('Criar conta') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
