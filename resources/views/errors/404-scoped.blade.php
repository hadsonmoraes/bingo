@extends('layouts.app')

@section('title', 'Partida não encontrada')

@section('content')
    <div class="mx-auto max-w-md text-center py-12">
        <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-red-100">
            <svg class="h-10 w-10 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>

        <h1 class="text-2xl font-bold text-slate-900">Partida não encontrada</h1>

        <p class="mt-3 text-slate-600">{{ $message ?? 'Esta partida não foi encontrada ou não pertence a você.' }}</p>

        <div class="mt-6 flex justify-center gap-3">
            <a href="{{ route('games.index') }}"
               class="rounded-xl bg-amber-500 px-6 py-3 font-bold text-slate-900 hover:bg-amber-400 transition">
                Voltar para minhas partidas
            </a>
            <a href="{{ url('/') }}"
               class="rounded-xl bg-slate-200 px-6 py-3 font-semibold text-slate-700 hover:bg-slate-300 transition">
                Ir para o início
            </a>
        </div>
    </div>
@endsection