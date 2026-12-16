@extends('layouts.admin')
@section('title', 'Criar Usuário')

@section('admin-header')
    <a href="{{ route('admin.users.index') }}" class="mb-4 inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-slate-900 cursor-pointer">
        <span aria-hidden="true">←</span> Voltar para usuários
    </a>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-slate-900 text-xl font-bold text-amber-400">+</span>
        <div class="min-w-0">
            <p class="text-sm font-semibold text-amber-700">Criar novo usuário</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Novo usuário</h1>
            <p class="mt-1 text-sm text-slate-500">Defina o perfil de acesso e o status inicial da conta.</p>
        </div>
    </div>
@endsection

@section('admin-content')
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-1.5 block text-xs font-semibold text-slate-700">Nome</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required class="w-full rounded-xl border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500">
                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-semibold text-slate-700">E-mail</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required class="w-full rounded-xl border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="password" class="mb-1.5 block text-xs font-semibold text-slate-700">Senha</label>
                    <input type="password" name="password" id="password" required class="w-full rounded-xl border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500">
                    @error('password')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-slate-400">Mínimo de 8 caracteres.</p>
                </div>

                <div class="sm:col-span-2">
                    <label for="password_confirmation" class="mb-1.5 block text-xs font-semibold text-slate-700">Confirmar senha</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required class="w-full rounded-xl border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500">
                    @error('password_confirmation')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="role" class="mb-1.5 block text-xs font-semibold text-slate-700">Perfil</label>
                    <select name="role" id="role" class="w-full rounded-xl border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500">
                        <option value="admin" {{ old('role', 'participant') === 'admin' ? 'selected' : '' }}>Administrador</option>
                        <option value="organizer" {{ old('role', 'participant') === 'organizer' ? 'selected' : '' }}>Organizador</option>
                        <option value="participant" {{ old('role', 'participant') === 'participant' ? 'selected' : '' }}>Participante</option>
                    </select>
                    @error('role')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-xs font-semibold text-slate-700">Status</label>
                    <select name="status" id="status" class="w-full rounded-xl border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500">
                        <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Ativo</option>
                        <option value="inactive" {{ old('status', 'active') === 'inactive' ? 'selected' : '' }}>Inativo</option>
                    </select>
                    @error('status')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6 flex gap-3">
                <x-primary-button type="submit">Criar usuário</x-primary-button>
                <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
