@extends('layouts.app')
@section('title', 'Lixeira Administrativa')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Lixeira</h1>
    </div>

    {{-- Abas de tipo --}}
    <div class="mt-4 border-b border-slate-200">
        <nav class="flex gap-1" aria-label="Tipos de lixeira">
            <a href="{{ route('admin.trash.index', ['type' => 'users']) }}" class="px-4 py-2 text-sm font-medium {{ request('type', 'users') === 'users' ? 'border-b-2 border-amber-500 text-amber-600' : 'text-slate-500 hover:text-slate-700' }}">Usuários</a>
            <a href="{{ route('admin.trash.index', ['type' => 'games']) }}" class="px-4 py-2 text-sm font-medium {{ request('type', 'users') === 'games' ? 'border-b-2 border-amber-500 text-amber-600' : 'text-slate-500 hover:text-slate-700' }}">Jogos</a>
            <a href="{{ route('admin.trash.index', ['type' => 'cards']) }}" class="px-4 py-2 text-sm font-medium {{ request('type', 'users') === 'cards' ? 'border-b-2 border-amber-500 text-amber-600' : 'text-slate-500 hover:text-slate-700' }}">Cartelas</a>
            <a href="{{ route('admin.trash.index', ['type' => 'participations']) }}" class="px-4 py-2 text-sm font-medium {{ request('type', 'users') === 'participations' ? 'border-b-2 border-amber-500 text-amber-600' : 'text-slate-500 hover:text-slate-700' }}">Participações</a>
        </nav>
    </div>

    {{-- Tabela de itens excluídos --}}
    <div class="mt-6 overflow-hidden rounded-2xl bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Registro</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3">Excluído em</th>
                    <th class="px-4 py-3">Excluído por</th>
                    <th class="px-4 py-3">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $item)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold">
                            @if ($type === 'users')
                                {{ $item->name }} ({{ $item->email }})
                            @elseif ($type === 'games')
                                {{ $item->name }}
                            @elseif ($type === 'cards')
                                Cartela {{ $item->code }} (Jogo: {{ $item->game?->name ?? '—' }})
                            @elseif ($type === 'participations')
                                {{ $item->participant_name }} (Jogo: {{ $item->game?->name ?? '—' }})
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ ucfirst($type) }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-500">{{ $item->deleted_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3 text-slate-500">
                            @if ($type === 'users')
                                {{ $item->deletedBy?->name ?? '—' }}
                            @elseif ($type === 'games')
                                {{ $item->deletedBy?->name ?? '—' }}
                            @elseif ($type === 'cards')
                                {{ $item->deletedBy?->name ?? '—' }}
                            @elseif ($type === 'participations')
                                {{ $item->removed_by?->name ?? '—' }}
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                <form method="POST" action="{{ route('admin.trash.restore', ['type' => $type, 'id' => $item->id]) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-emerald-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-400" data-confirm="Restaurar este registro?">Restaurar</button>
                                </form>
                                <form method="POST" action="{{ route('admin.trash.force-delete', ['type' => $type, 'id' => $item->id]) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-red-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-400" data-confirm="EXCLUIR PERMANENTEMENTE? Esta ação não pode ser desfeita.">Excluir Definitivamente</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-slate-500">Nenhum registro excluído encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        
        {{ $items->links() }}
    </div>
@endsection
