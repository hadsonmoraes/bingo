@extends('layouts.app')
@section('title', $game->name)

@section('content')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">{{ $game->name }}</h1>
        <x-primary-button variant="secondary" href="{{ route('participant.index') }}">Meus Bingos</x-primary-button>
    </div>

    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        <strong>Participante:</strong> {{ $participation->participant_name }}
        <span class="ml-2">
            @if ($participation->participation_type === 'rapido')
                <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-700">Bingo Rápido</span>
            @else
                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">Bingo com Cadastro</span>
            @endif
        </span>
    </div>

    @if ($participation->status === 'pending')
        <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center">
            <h2 class="font-bold text-amber-900">Participação aguardando aprovação</h2>
            <p class="mt-2 text-sm text-amber-800">Sua cartela será gerada quando o organizador aprovar a solicitação.</p>
        </div>
    @elseif ($participation->status === 'rejected')
        <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 p-6 text-center">
            <h2 class="font-bold text-red-900">Participação não aprovada</h2>
            <p class="mt-2 text-sm text-red-800">Entre em contato com o organizador do evento para mais informações.</p>
        </div>
    @elseif ($participation->card)
        <div class="mt-6 rounded-2xl bg-white p-6 shadow">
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
            </div>
        </div>
    @else
        <div class="mt-6 rounded-2xl bg-amber-50 p-6 text-center border border-amber-200">
            <p class="text-amber-800">Sua cartela está sendo gerada. Aguarde um momento e recarregue a página.</p>
        </div>
    @endif
@endsection