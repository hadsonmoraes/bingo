<x-guest-layout>
    <div class="mb-4 text-sm text-slate-600">
        {{ __('Obrigado por se registrar! Antes de continuar, confirme seu endereço de e-mail clicando no link que acabamos de enviar. Não recebeu? Enviamos outro sem problema algum.') }}
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 text-sm font-medium text-emerald-600">
            {{ __('Um novo link de verificação foi enviado para o e-mail informado no cadastro.') }}
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    {{ __('Reenviar e-mail de verificação') }}
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="text-sm text-slate-600 underline hover:text-slate-900 rounded-md focus:outline-none focus:ring-2 focus:ring-amber-500 cursor-pointer">
                {{ __('Sair') }}
            </button>
        </form>
    </div>
</x-guest-layout>
