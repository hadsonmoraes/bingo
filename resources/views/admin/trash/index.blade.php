@extends('layouts.admin')
@section('title', 'Lixeira Administrativa')

@section('admin-header')
    <div>
        <p class="text-sm font-semibold text-amber-700">Recuperação de dados</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Lixeira</h1>
        <p class="mt-2 text-sm text-slate-500">Restaure registros excluídos ou remova-os permanentemente.</p>
    </div>
@endsection

@section('admin-content')
    <div class="mb-5 flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="note">
        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.008v.008H12v-.008ZM10.29 3.86 1.82 18a2.25 2.25 0 0 0 1.94 3.37h16.48A2.25 2.25 0 0 0 22.18 18L13.71 3.86a2.25 2.25 0 0 0-3.42 0Z" /></svg>
        <p>A exclusão definitiva não pode ser desfeita. Confira os dados antes de confirmar.</p>
    </div>

    <div class="overflow-x-auto border-b border-slate-200">
        <nav class="flex min-w-max gap-1" aria-label="Tipos de lixeira">
            <a href="{{ route('admin.trash.index', ['type' => 'users']) }}" class="px-4 py-2 text-sm font-medium {{ request('type', 'users') === 'users' ? 'border-b-2 border-amber-500 text-amber-600' : 'text-slate-500 hover:text-slate-700' }}">Usuários</a>
            <a href="{{ route('admin.trash.index', ['type' => 'games']) }}" class="px-4 py-2 text-sm font-medium {{ request('type', 'users') === 'games' ? 'border-b-2 border-amber-500 text-amber-600' : 'text-slate-500 hover:text-slate-700' }}">Jogos</a>
            <a href="{{ route('admin.trash.index', ['type' => 'cards']) }}" class="px-4 py-2 text-sm font-medium {{ request('type', 'users') === 'cards' ? 'border-b-2 border-amber-500 text-amber-600' : 'text-slate-500 hover:text-slate-700' }}">Cartelas</a>
            <a href="{{ route('admin.trash.index', ['type' => 'participations']) }}" class="px-4 py-2 text-sm font-medium {{ request('type', 'users') === 'participations' ? 'border-b-2 border-amber-500 text-amber-600' : 'text-slate-500 hover:text-slate-700' }}">Participações</a>
        </nav>
    </div>

    <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
        <table class="w-full min-w-[52rem] text-left text-sm">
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
        </div>

        @if ($items->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $items->links() }}</div>
        @endif
    </div>
@endsection
