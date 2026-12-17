@extends('layouts.app')
@section('title', 'Sua Cartela - ' . $game->name)

@section('content')
    <div class="min-h-screen py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl mx-auto space-y-8">
            <div class="text-center">
                <h1 class="text-3xl font-extrabold text-slate-900">{{ $game->name }}</h1>
                <p class="mt-2 text-slate-600">Participante: <strong>{{ $participation->participant_name }}</strong></p>
                @if ($participation->card)
                    <p class="mt-1 text-slate-500">Cartela: <span class="font-mono">{{ $participation->card->code }}</span></p>
                @endif
            </div>

            @if ($participation->status === 'pending')
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center">
                    <h2 class="font-bold text-amber-900">Participação aguardando aprovação</h2>
                    <p class="mt-2 text-sm text-amber-800">O organizador analisará sua solicitação. Volte neste mesmo link para acompanhar o resultado.</p>
                </div>
            @elseif ($participation->status === 'rejected')
                <div class="rounded-2xl border border-red-200 bg-red-50 p-6 text-center">
                    <h2 class="font-bold text-red-900">Participação não aprovada</h2>
                    <p class="mt-2 text-sm text-red-800">Entre em contato com o organizador do evento para mais informações.</p>
                </div>
            @elseif ($participation->card)
                <div class="rounded-2xl bg-white p-6 shadow">
                    <div class="text-center mb-4">
                        <p class="text-sm text-slate-500">Sua cartela</p>
                        <p class="text-xl font-bold font-mono text-amber-600">{{ $participation->card->code }}</p>
                        @if ($eligiblePrize = $participation->card->eligibleFromPrize)
                            <p class="mx-auto mt-3 max-w-md rounded-xl bg-amber-50 p-3 text-sm text-amber-800">
                                Sua cartela foi gerada durante a partida e só vale a partir do prêmio
                                <strong>{{ $eligiblePrize->name }}</strong>. Ela não disputa os prêmios
                                anteriores nem o que já está em disputa.
                            </p>
                        @endif
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse">
                            <thead>
                                @if ($game->use_letters)
                                    <tr class="bg-slate-100">
                                        @foreach ($game->letters() as $letter)
                                            <th class="w-1/5 py-2 text-center font-bold text-slate-700">{{ $letter }}</th>
                                        @endforeach
                                    </tr>
                                @endif
                            </thead>
                            <tbody>
                                @foreach ($participation->card->grid as $rowIndex => $row)
                                    <tr>
                                        @foreach ($row as $colIndex => $number)
                                            <td class="w-1/5 py-3 text-center border border-slate-200 {{ $rowIndex === 2 && $colIndex === 2 ? 'bg-amber-50' : '' }}">
                                                @if ($number !== null)
                                                    <span class="text-lg font-bold text-slate-900">{{ $number }}</span>
                                                @else
                                                    <span class="text-lg font-bold text-amber-500">★</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-6 text-center">
                        <p class="text-sm text-slate-500">Acompanhe o sorteio pelo link: <a href="{{ $game->cardPublicUrl($participation->card) }}" class="text-amber-600 hover:underline" target="_blank">Acompanhar online</a></p>
                        @if ($game->visibility !== \App\Models\Game::VISIBILITY_PRIVATE)
                            <p class="mt-3 text-xs text-slate-500">
                                <strong>Salve este link pessoal</strong> (nos favoritos) para recuperar sua cartela sem senha, mesmo após limpar os cookies ou trocar de navegador:
                                <a href="{{ route('bingo-rapido.show', [$game, $participation->participation_token]) }}" class="mt-1 block break-all text-amber-600 hover:underline">{{ route('bingo-rapido.show', [$game, $participation->participation_token]) }}</a>
                            </p>
                        @endif
                    </div>
                </div>
            @else
                <div class="rounded-2xl bg-amber-50 p-6 text-center border border-amber-200">
                    <p class="text-amber-800">Sua cartela está sendo gerada. Aguarde um momento e recarregue a página.</p>
                </div>
            @endif

            <div class="text-center">
                <a href="{{ $game->screenUrl() }}" class="text-amber-600 hover:underline">Acompanhar o jogo</a>
            </div>
        </div>
    </div>
@endsection