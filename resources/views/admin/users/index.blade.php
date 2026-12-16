@extends('layouts.admin')
@section('title', 'Gerenciar Usuários')

@section('admin-header')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold text-amber-700">Gestão de acesso</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Usuários</h1>
            <p class="mt-2 text-sm text-slate-500">Consulte perfis, participações e o status de cada conta.</p>
        </div>
        <p class="text-sm text-slate-500"><strong class="font-semibold text-slate-800">{{ $users->total() }}</strong> {{ $users->total() === 1 ? 'usuário encontrado' : 'usuários encontrados' }}</p>
    </div>
@endsection

@section('admin-content')

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-[minmax(16rem,1fr)_12rem_12rem_auto] xl:items-end">
            <div class="sm:col-span-2 xl:col-span-1">
                <label for="search" class="mb-1.5 block text-xs font-semibold text-slate-700">Buscar usuário</label>
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-2.5 h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.2-5.2m2.45-5.05a7.5 7.5 0 1 1-15 0 7.5 7.5 0 0 1 15 0Z" /></svg>
                    <input type="search" name="search" id="search" value="{{ request('search') }}" placeholder="Nome ou e-mail" class="w-full rounded-xl border-slate-300 py-2 pl-10 pr-3 text-sm shadow-sm placeholder:text-slate-400 focus:border-amber-500 focus:ring-amber-500">
                </div>
            </div>
            <div>
                <label for="type" class="mb-1.5 block text-xs font-semibold text-slate-700">Tipo de conta</label>
                <select name="type" id="type" class="w-full rounded-xl border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500">
                    <option value="">Todos os tipos</option>
                    <option value="admin" @selected(request('type') === 'admin')>Administradores</option>
                    <option value="organizer" @selected(request('type') === 'organizer')>Organizadores</option>
                    <option value="participant" @selected(request('type') === 'participant')>Participantes</option>
                </select>
            </div>
            <div>
                <label for="status" class="mb-1.5 block text-xs font-semibold text-slate-700">Status</label>
                <select name="status" id="status" class="w-full rounded-xl border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500">
                    <option value="">Todos os status</option>
                    <option value="active" @selected(request('status') === 'active')>Ativos</option>
                    <option value="blocked" @selected(request('status') === 'blocked')>Bloqueados</option>
                    <option value="deleted" @selected(request('status') === 'deleted')>Excluídos</option>
                </select>
            </div>
            <div class="flex gap-2 sm:col-span-2 xl:col-span-1">
                <button type="submit" class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700">Filtrar</button>
                @if (request()->hasAny(['search', 'type', 'status']))
                    <a href="{{ route('admin.users.index') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Limpar</a>
                @endif
            </div>
        </form>
    </div>

    <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
        <table class="w-full min-w-[64rem] text-left text-sm">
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
                    <tr class="transition hover:bg-slate-50/80 {{ $user->trashed() ? 'bg-slate-50/50' : '' }}">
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
        </div>

        @if ($users->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $users->links() }}</div>
        @endif
    </div>
@endsection
