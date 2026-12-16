@extends('layouts.app')
@section('title', 'Bingo Rápido - ' . $game->name)

@section('content')
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <div>
                <h2 class="mt-6 text-center text-3xl font-extrabold text-slate-900">{{ $game->name }}</h2>
                <p class="mt-2 text-center text-sm text-slate-600">Bingo Rápido — participe sem cadastro</p>
            </div>

            <form class="mt-8 space-y-6" method="POST"
                action="{{ route('bingo-rapido.generate', ['game' => $game, 'token' => $token]) }}">
                @csrf

                <div class="rounded-2xl bg-white p-8 shadow">
                    <div class="space-y-4">
                        <div>
                            <label for="name" class="block text-sm font-medium text-slate-700">Seu nome <span
                                    class="text-red-500">*</span></label>
                            <input id="name" name="name" type="text" required autocomplete="name"
                                class="mt-1 appearance-none relative block w-full px-3 py-2 border border-slate-300 placeholder-slate-500 text-slate-900 rounded-lg focus:outline-none focus:ring-amber-500 focus:border-amber-500 focus:z-10 sm:text-sm">
                        </div>
                    </div>

                    <div>
                        <button type="submit"
                            class="group relative w-full flex justify-center mt-2 py-3 px-4 border border-transparent text-sm font-semibold rounded-lg text-white bg-amber-500 hover:bg-amber-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-amber-500 cursor-pointer">
                            <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                                <svg class="h-5 w-5 text-amber-300" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z"
                                        clip-rule="evenodd"></path>
                                </svg>
                            </span>
                            Gerar minha cartela
                        </button>
                    </div>
                </div>
            </form>

            <p class="mt-6 text-center text-sm text-slate-500">
                Ao participar, você concorda que seu nome será visível para o organizador do bingo.
            </p>
        </div>
    </div>
@endsection
