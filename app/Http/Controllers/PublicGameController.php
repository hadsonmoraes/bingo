<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicGameController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(Setting::isPublicGalleryEnabled(), 404);

        $games = Game::query()
            ->whereIn('visibility', [Game::VISIBILITY_PUBLIC, Game::VISIBILITY_APPROVAL])
            ->withCount(['cards', 'prizes'])
            ->when($request->string('search')->trim()->isNotEmpty(), function ($query) use ($request): void {
                $search = $request->string('search')->trim()->toString();
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('organization_name', 'like', "%{$search}%");
                });
            })
            ->when(in_array($request->query('mode'), array_keys(Game::MODES), true), fn ($query) => $query->where('mode', $request->query('mode')))
            ->when($request->query('registration') === 'open', fn ($query) => $query->where('registration_closed', false)->where('status', '!=', Game::STATUS_FINISHED))
            ->when($request->query('registration') === 'closed', fn ($query) => $query->where(fn ($query) => $query->where('registration_closed', true)->orWhere('status', Game::STATUS_FINISHED)))
            ->when($request->query('sort') === 'name', fn ($query) => $query->orderBy('name'), fn ($query) => $query->latest('event_date')->latest('id'))
            ->paginate(12)
            ->withQueryString();

        return view('games.public-index', [
            'games' => $games,
            'filters' => $request->only(['search', 'mode', 'registration', 'sort']),
        ]);
    }

    public function show(Game $game): View
    {
        abort_unless($game->isPubliclyListed(), 404);

        return view('games.public-show', [
            'game' => $game->load(['prizes' => fn ($query) => $query->orderBy('sort_order')]),
        ]);
    }
}
