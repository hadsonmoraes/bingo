@extends('layouts.app')
@section('title', 'Meus Bingos')

@section('content')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Meus Bingos</h1>
    </div>

    <div class="mt-6 overflow-hidden rounded-2xl bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Jogo</th>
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
                            <a href="{{ route('participant.show', $participation->game) }}" class="text-slate-900 hover:text-amber-600">{{ $participation->game->name }}</a>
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
                            <a href="{{ route('participant.show', $participation->game) }}" class="rounded-lg bg-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-300">Abrir</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">Você não está participando de nenhum bingo.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        
        {{ $participations->links() }}
    </div>
@endsection