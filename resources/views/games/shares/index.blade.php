@extends('layouts.app')
@section('title', 'Compartilhamento - ' . $game->name)

@section('content')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Gerenciar Acessos</h1>
        <a href="{{ route('games.show', $game) }}" class="rounded-lg bg-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-300">
            Voltar ao jogo
        </a>
    </div>

    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        <strong>Compartilhe este jogo com outros usuários:</strong> Selecione um usuário e atribua um nível de acesso. O usuário precisará aceitar o convite para acessar o jogo.
    </div>

    {{-- Lista de usuários com acesso --}}
    <div class="mt-8">
        <h2 class="mb-4 text-lg font-semibold text-slate-800">Usuários com Acesso</h2>
        
        <div class="overflow-hidden rounded-2xl bg-white shadow">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Usuário</th>
                        <th class="px-4 py-3">E-mail</th>
                        <th class="px-4 py-3">Nível de Acesso</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($shares as $share)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-semibold">
                                {{ $share->user->name }}
                                @if($share->user_id === $game->owner_id)
                                    <span class="ml-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">Proprietário</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $share->user->email }}</td>
                            <td class="px-4 py-3">
                                @if($share->role === 'owner')
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">Proprietário</span>
                                @elseif($share->role === 'admin')
                                    <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-700">Administrador</span>
                                @elseif($share->role === 'operator')
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">Operador</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">Visualizador</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($share->status === 'active')
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">Ativo</span>
                                @elseif($share->status === 'pending')
                                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">Pendente</span>
                                @else
                                    <span class="rounded-full bg-slate-50 px-2 py-0.5 text-xs font-semibold text-slate-500">Revogado</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($share->user_id !== $game->owner_id && $share->status === 'active')
                                    <form method="POST" action="{{ route('games.shares.revoke', [$game, $share]) }}" class="inline"
                                          data-confirm="O acesso de {{ $share->user->name }} será removido imediatamente. Esta ação pode ser revertida com um novo convite."
                                          data-confirm-title="Revogar acesso?"
                                          data-confirm-button="Revogar acesso">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-100">
                                            Revogar
                                        </button>
                                    </form>
                                @endif
                                
                                @if($share->status === 'pending' && $share->user_id === auth()->id())
                                    <form method="POST" action="{{ route('games.shares.accept', [$game, $share]) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500">
                                            Aceitar Convite
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                                Nenhum usuário tem acesso a este jogo ainda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Formulário para adicionar usuário --}}
    <div class="mt-8">
        <h2 class="mb-4 text-lg font-semibold text-slate-800">Adicionar Usuário</h2>
        
        <div class="rounded-2xl bg-white p-6 shadow">
            <form method="POST" action="{{ route('games.shares.store', $game) }}">
                @csrf
                
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="user_id" class="block text-sm font-medium text-slate-700">Selecionar Usuário</label>
                        <select name="user_id" id="user_id" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 shadow-sm focus:border-amber-500 focus:outline-none focus:ring-amber-500">
                            <option value="">Escolha um usuário...</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                        @error('user_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div>
                        <label for="role" class="block text-sm font-medium text-slate-700">Nível de Acesso</label>
                        <select name="role" id="role" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 shadow-sm focus:border-amber-500 focus:outline-none focus:ring-amber-500">
                            <option value="viewer">Visualizador</option>
                            <option value="operator">Operador</option>
                            <option value="admin">Administrador</option>
                        </select>
                        @error('role')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                
                <div class="mt-6">
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                        Enviar Convite
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
