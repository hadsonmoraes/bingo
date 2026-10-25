<section class="space-y-6">
    <header>
        <h2 class="text-lg font-semibold text-red-700">
            {{ __('Excluir conta') }}
        </h2>

        <p class="mt-1 text-sm text-slate-600">
            {{ __('Ao excluir sua conta, todos os seus dados serão removidos permanentemente. Confirme sua senha para continuar.') }}
        </p>
    </header>

    <form method="post" action="{{ route('profile.destroy') }}" onsubmit="return confirm('{{ __('Tem certeza de que deseja excluir sua conta? Esta ação não pode ser desfeita.') }}')">
        @csrf
        @method('delete')

        <div>
            <x-input-label for="password" value="{{ __('Senha') }}" class="sr-only" />
            <x-text-input id="password" name="password" type="password" class="mt-1 block w-3/4" placeholder="{{ __('Senha') }}" />
            <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500 focus:outline-none focus:ring-2 focus:ring-red-500">
                {{ __('Excluir conta') }}
            </button>
        </div>
    </form>
</section>
