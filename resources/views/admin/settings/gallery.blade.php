@extends('layouts.admin')
@section('title', 'Configuração da Vitrine Pública')

@section('admin-header')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold text-amber-700">Configurações do sistema</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Vitrine pública</h1>
            <p class="mt-2 text-sm text-slate-500">Controle se os jogos públicos aparecem na vitrine pública (/bingos).</p>
        </div>
    </div>
@endsection

@section('admin-content')
    <div class="max-w-xl">
        <form method="POST" action="{{ route('admin.settings.gallery.update') }}" class="rounded-2xl bg-white p-6 shadow">
            @csrf

            <div class="mb-6">
                <label class="flex items-center gap-3 cursor-pointer">
                    {{-- Hidden garante que o campo seja enviado também quando
                         desmarcado (caso contrário a validação required falha
                         e a vitrine nunca pode ser desativada) --}}
                    <input type="hidden" name="enabled" value="0">
                    <input type="checkbox" name="enabled" value="1"
                        class="rounded border-slate-300 text-amber-600 focus:ring-amber-500"
                        @checked($enabled)>
                    <span>
                        <span class="block text-lg font-semibold text-slate-700">
                            Habilitar vitrine pública
                        </span>
                        <span class="mt-1 text-sm text-slate-500">
                            Quando ativada, jogos com visibilidade "Público" ou "Público com aprovação"
                            aparecem na vitrine pública em /bingos. Quando desativada, a vitrine fica
                            indisponível para todos os visitantes.
                        </span>
                    </span>
                </label>
            </div>

            <div class="flex justify-end gap-3 pt-4">
                <x-primary-button variant="secondary" href="{{ route('admin.dashboard') }}">Cancelar</x-primary-button>
                <x-primary-button type="submit">
                    @if ($enabled)
                        Desativar vitrine
                    @else
                        Ativar vitrine
                    @endif
                </x-primary-button>
            </div>
        </form>

        <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-4">
            <p class="text-sm text-slate-600">
                <strong class="text-slate-900">Status atual:</strong>
                <span class="ml-2 inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold
                    @if ($enabled) bg-emerald-100 text-emerald-700 @else bg-red-100 text-red-700 @endif">
                    @if ($enabled) ● @else ● @endif
                    {{ $enabled ? 'Ativa' : 'Desativada' }}
                </span>
            </p>
        </div>
    </div>
@endsection
