@extends('layouts.app')
@section('title', 'Usuário - ' . $user->name)

@section('content')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">{{ $user->name }}</h1>
        <a href="{{ route('admin.users.index') }}" class="rounded-lg bg-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-300">Voltar</a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <div class="rounded-2xl bg-white p-6 shadow">
                <h3 class="font-semibold text-slate-800">Informações</h3>
                <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                    <dt class="text-sm text-slate-500">Nome</dt>
                    <dd class="font-semibold">{{ $user->name }}</dd>
                    
                    <dt class="text-sm text-slate-500">E-mail</dt>
                    <dd class="font-semibold">{{ $user->email }}</dd>
                    
                    <dt class="text-sm text-slate-500">Tipo</dt>
                    <dd>
                        @if ($user->isAdmin())
                            <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">Administrador</span>
                        @elseif ($user->isOrganizer())
                            <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-700">Organizador</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">Participante</span>
                        @endif
                    </dd>
                    
                    <dt class="text-sm text-slate-500">Status</dt>
                    <dd>
                        @if ($user->trashed())
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-500">Excluído</span>
                        @elseif ($user->isBlocked())
                            <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">Bloqueado</span>
                        @elseif ($user->status === 'active')
                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">Ativo</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-500">{{ $user->status }}</span>
                        @endif
                    </dd>
                    
                    <dt class="text-sm text-slate-500">Cadastrado em</dt>
                    <dd class="font-semibold">{{ $user->created_at->format('d/m/Y H:i') }}</dd>
                    
                    <dt class="text-sm text-slate-500">Último acesso</dt>
                    <dd class="font-semibold">{{ $user->last_login_at?->format('d/m/Y H:i') ?? 'Nunca' }}</dd>
                    
                    @if ($user->isBlocked())
                        <dt class="text-sm text-slate-500">Bloqueado em</dt>
                        <dd class="font-semibold">{{ $user->blocked_at->format('d/m/Y H:i') }}</dd>
                        
                        <dt class="text-sm text-slate-500">Motivo</dt>
                        <dd class="font-semibold">{{ $user->blocked_reason }}</dd>
                        
                        <dt class="text-sm text-slate-500">Bloqueado por</dt>
                        <dd class="font-semibold">{{ $user->blockedBy?->name ?? '—' }}</dd>
                    @endif
                    
                    @if ($user->trashed())
                        <dt class="text-sm text-slate-500">Excluído em</dt>
                        <dd class="font-semibold">{{ $user->deleted_at->format('d/m/Y H:i') }}</dd>
                    @endif
                </dl>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow">
                <h3 class="font-semibold text-slate-800">Estatísticas</h3>
                <dl class="mt-4 grid gap-3 sm:grid-cols-4">
                    <dt class="text-sm text-slate-500">Jogos criados</dt>
                    <dd class="font-bold text-2xl">{{ $user->games_count }}</dd>
                    
                    <dt class="text-sm text-slate-500">Participações</dt>
                    <dd class="font-bold text-2xl">{{ $user->participations_count }}</dd>
                </dl>
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-2xl bg-white p-6 shadow">
                <h3 class="font-semibold text-slate-800">Ações</h3>
                <div class="mt-4 flex flex-wrap gap-3">
                    @if (! $user->trashed())
                        @if (! $user->isAdmin())
                            @if (! $user->isBlocked())
                                <form method="POST" action="{{ route('admin.users.block', $user) }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="reason" value="Bloqueio administrativo">
                                    <button type="submit" class="rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-amber-400" data-confirm="Bloquear este usuário?">Bloquear</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.users.unblock', $user) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-400">Desbloquear</button>
                                </form>
                            @endif
                            
                            <form method="POST" action="{{ route('admin.users.delete', $user) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg bg-red-500 px-4 py-2 text-sm font-semibold text-white hover:bg-red-400" data-confirm="Excluir este usuário? Seus jogos e dados serão preservados.">Excluir</button>
                            </form>
                        @else
                            <span class="text-sm text-slate-400">Administradores não podem ser bloqueados ou excluídos.</span>
                        @endif
                    @else
                        <form method="POST" action="{{ route('admin.users.restore', $user->id) }}" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-400" data-confirm="Restaurar este usuário?">Restaurar</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
