@extends('layouts.app')
@section('title', 'Participantes - ' . $game->name)

@section('content')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Participantes</h1>
        <x-primary-button variant="secondary" href="{{ route('games.show', $game) }}">Voltar ao jogo</x-primary-button>
    </div>

    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        <strong>Modalidade:</strong> 
        @if ($game->online_participation_type === 'rapido')
            <span class="ml-2 rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-700">Bingo Rápido</span>
        @elseif ($game->online_participation_type === 'cadastro')
            <span class="ml-2 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">Bingo com Cadastro</span>
        @else
            <span class="ml-2 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">Presencial</span>
        @endif
    </div>

    {{-- MELHORIA-003: Controle de abertura/encerramento de inscrições --}}
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4 shadow-sm
        {{ $game->isRegistrationOpen() ? 'border-emerald-200 bg-emerald-50' : 'border-red-200 bg-red-50' }}">
        <div class="text-sm">
            <strong class="{{ $game->isRegistrationOpen() ? 'text-emerald-900' : 'text-red-900' }}">
                Inscrições: {{ $game->isRegistrationOpen() ? 'Abertas' : 'Encerradas' }}
            </strong>
            @if (! $game->isRegistrationOpen() && $game->registration_closed_at)
                <p class="mt-0.5 text-xs text-red-700">
                    Encerradas em {{ $game->registration_closed_at->format('d/m/Y H:i') }}.
                    Novos participantes não conseguem gerar cartelas; participantes existentes continuam jogando.
                </p>
            @endif
        </div>
        @if ($game->status !== \App\Models\Game::STATUS_FINISHED)
            @if ($game->isRegistrationOpen())
                <form method="POST" action="{{ route('games.registration.close', $game) }}">
                    @csrf
                    <x-primary-button variant="danger" size="sm" type="submit" data-confirm="Encerrar as inscrições deste bingo? Novos participantes não conseguirão gerar cartelas.">Encerrar inscrições</x-primary-button>
                </form>
            @else
                <form method="POST" action="{{ route('games.registration.open', $game) }}">
                    @csrf
                    <x-primary-button size="sm" type="submit">Reabrir inscrições</x-primary-button>
                </form>
            @endif
        @endif
    </div>

    <div class="mt-6 overflow-hidden rounded-2xl bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Participante</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Cartela</th>
                    <th class="px-4 py-3">Entrada</th>
                    <th class="px-4 py-3">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($participations as $participation)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold">
                            {{ $participation->participant_name }}
                            @if ($participation->participant_email)
                                <br><span class="text-xs text-slate-500">{{ $participation->participant_email }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($participation->participation_type === 'rapido')
                                <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-700">Bingo Rápido</span>
                            @else
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">Bingo com Cadastro</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($participation->status === 'active')
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">Ativo</span>
                            @elseif ($participation->status === 'removed')
                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">Removido</span>
                            @elseif ($participation->status === 'pending')
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">Pendente</span>
                            @elseif ($participation->status === 'rejected')
                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">Rejeitado</span>
                            @else
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-500">{{ $participation->statusLabel() }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($participation->card)
                                <span class="font-mono">{{ $participation->card->code }}</span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-500">{{ $participation->joined_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($participation->status === 'active')
                                <form method="POST" action="{{ route('games.participants.destroy', [$game, $participation]) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <x-primary-button variant="danger" size="sm" type="submit" data-confirm="Remover esta participação? A cartela será cancelada.">Remover</x-primary-button>
                                </form>
                            @elseif ($participation->status === 'pending')
                                {{-- MELHORIA-002: Botões para aprovar/rejeitar participação pendente --}}
                                <div class="flex gap-1">
                                    <form method="POST" action="{{ route('games.participants.approve', [$game, $participation]) }}" class="inline">
                                        @csrf
                                        <x-primary-button variant="primary" size="sm" type="submit" data-confirm="Aprovar participação de {{ $participation->participant_name }}?">✓ Aprovar</x-primary-button>
                                    </form>
                                    <form method="POST" action="{{ route('games.participants.reject', [$game, $participation]) }}" class="inline">
                                        @csrf
                                        <x-primary-button variant="danger" size="sm" type="submit" data-confirm="Rejeitar participação de {{ $participation->participant_name }}?">✗ Rejeitar</x-primary-button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">Nenhum participante cadastrado.</td>
                    </tr>
                @endforelse
            </tbody
        </table>
        
        {{ $participations->links() }}
    </div>
@endsection