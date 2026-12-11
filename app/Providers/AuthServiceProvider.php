<?php

namespace App\Providers;

use App\Models\Card;
use App\Models\Game;
use App\Models\GameShare;
use App\Models\PdfExport;
use App\Models\Prize;
use App\Models\Winner;
use App\Policies\CardPolicy;
use App\Policies\GamePolicy;
use App\Policies\GameSharePolicy;
use App\Policies\PdfExportPolicy;
use App\Policies\PrizePolicy;
use App\Policies\WinnerPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Game::class => GamePolicy::class,
        Prize::class => PrizePolicy::class,
        Card::class => CardPolicy::class,
        Winner::class => WinnerPolicy::class,
        PdfExport::class => PdfExportPolicy::class,
        GameShare::class => GameSharePolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
}
