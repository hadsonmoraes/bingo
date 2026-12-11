@extends('layouts.app')
@section('title', 'Gerenciar Usuários')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Gerenciar Usuários</h1>
    </div>

    {{-- Filtros --}}
    <div class="mt-4 rounded-2xl bg-white p-4 shadow">
        <form method="GET" class="flex flex-wrap gap-4">
            <div>
                <label for="search" class="sr-only">Pesquisar</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Pesquisar por nome ou e-mail..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-amber-500 w-64">
            </div>
            
            <div>
                <select name="type" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-amber-500">
                    <option value="">Todos os tipos</option>
                    <option value="admin" {{ request('type') === 'admin' ? 'selected' : '' }}>Administradores</option>
                    <option value="organizer" {{ request('type') === 'organizer' ? 'selected' : '' }}>Organizadores</option>
                    <option value="participant" {{ request('type') === 'participant' ? 'selected' : '' }}>Participantes</option>
                </select>
            </div>
            
            <div>
                <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-amber-500">
                    <option value="">Todos os status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Ativos</option>
                    <option value="blocked" {{ request('status') === 'blocked' ? 'selected' : '' }}>Bloqueados</option>
                    <option value="deleted" {{ request('status') === 'deleted' ? 'selected' : '' }}>Excluídos</option>
                </select>
            </div>
            
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Filtrar</button>
            <a href="{{ route('admin.users.index') }}" class="rounded-lg bg-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-300">Limpar</a>
        </form>
    </div>

    {{-- Tabela de usuários --}}
    <div class="mt-6 overflow-hidden rounded-2xl bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Usuário</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Jogos</th>
                    <th class="px-4 py-3">Participações</th>
                    <th class="px-4 py-3">Último Acesso</th>
                    <th class="px-4 py-3">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $user)
                    <tr class="hover:bg-slate-50 {{ $user->trashed() ? 'opacity-50' : '' }}">
                        <td class="px-4 py-3">
                            <div>
                                <p class="font-semibold {{ $user->trashed() ? 'text-slate-400' : 'text-slate-900' }}">{{ $user->name }}</p>
                                <p class="text-slate-500 text-xs">{{ $user->email }}</p>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            @if ($user->isAdmin())
                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">Administrador</span>
                            @elseif ($user->isOrganizer())
                                <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-700">Organizador</span>
                            @else
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">Participante</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($user->trashed())
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-500">Excluído</span>
                            @elseif ($user->isBlocked())
                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">Bloqueado</span>
                            @elseif ($user->status === 'active')
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">Ativo</span>
                            @else
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-500">{{ $user->status }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $user->games_count }}</td>
                        <td class="px-4 py-3">{{ $user->participations_count }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $user->last_login_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                <a href="{{ route('admin.users.show', $user) }}" class="rounded-lg bg-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-300">Ver</a>
                                
                                @if (! $user->trashed())
                                    @if (! $user->isAdmin())
                                        @if (! $user->isBlocked())
                                            <form method="POST" action="{{ route('admin.users.block', $user) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="reason" value="Bloqueio administrativo">
                                                <button type="submit" class="rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-slate-900 hover:bg-amber-400" data-confirm="Bloquear este usuário?">Bloquear</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.users.unblock', $user) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-emerald-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-400">Desbloquear</button>
                                            </form>
                                        @endif
                                        
                                        <form method="POST" action="{{ route('admin.users.delete', $user) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg bg-red-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-400" data-confirm="Excluir este usuário? Seus jogos e dados serão preservados.">Excluir</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Protegido</span>
                                    @endif
                                @else
                                    <form method="POST" action="{{ route('admin.users.restore', $user->id) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-emerald-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-400" data-confirm="Restaurar este usuário?">Restaurar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-500">Nenhum usuário encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        
        {{ $users->links() }}
    </div>
@endsection
