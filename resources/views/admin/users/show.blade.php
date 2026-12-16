@extends('layouts.admin')
@section('title', 'Usuário - ' . $user->name)

@section('admin-header')
    <a href="{{ route('admin.users.index') }}" class="mb-4 inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-slate-900">
        <span aria-hidden="true">←</span> Voltar para usuários
    </a>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-slate-900 text-xl font-bold text-amber-400">{{ str($user->name)->substr(0, 1)->upper() }}</span>
        <div class="min-w-0">
            <p class="text-sm font-semibold text-amber-700">Detalhes do usuário</p>
            <h1 class="mt-1 truncate text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">{{ $user->name }}</h1>
            <p class="mt-1 break-all text-sm text-slate-500">{{ $user->email }}</p>
        </div>
    </div>
@endsection

@section('admin-content')

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="grid content-start gap-6 xl:col-span-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="font-semibold text-slate-800">Informações da conta</h2>
                <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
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

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="font-semibold text-slate-800">Atividade na plataforma</h2>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <dt class="text-sm text-slate-500">Jogos criados</dt>
                        <dd class="mt-1 text-2xl font-bold text-slate-900">{{ $user->games_count }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <dt class="text-sm text-slate-500">Participações</dt>
                        <dd class="mt-1 text-2xl font-bold text-slate-900">{{ $user->participations_count }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div>
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm xl:sticky xl:top-6">
                <h2 class="font-semibold text-slate-800">Ações da conta</h2>
                <p class="mt-1 text-xs leading-5 text-slate-500">As alterações de acesso são aplicadas imediatamente.</p>
                <div class="mt-5 grid gap-3">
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
