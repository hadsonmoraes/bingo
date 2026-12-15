<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\BlockedUserMiddleware;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->append(BlockedUserMiddleware::class);
        // BUG-004: Removidas exceções CSRF - agora validadas via header X-CSRF-TOKEN
        $middleware->validateCsrfTokens(except: [
            // Nenhuma exceção - todas as rotas POST/PUT/DELETE exigem CSRF válido
        ]);
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'blocked' => BlockedUserMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Handler customizado para ModelNotFoundException em rotas scoped (games/{game}/...)
        // Retorna 404 com mensagem amigável em vez de 404 genérico quando o recurso pertence a outro jogo
        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            // Verifica se é uma rota scoped (games/{game}/...)
            if ($request->is('games/*')) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Recurso não encontrado nesta partida.',
                        'type' => 'error',
                    ], 404);
                }

                // Para requisições web, retorna 404 com view customizada ou redirect com mensagem
                return response()->view('errors.404-scoped', [
                    'message' => 'Esta partida não foi encontrada ou não pertence a você.',
                ], 404);
            }

            return null; // Deixa o handler padrão processar
        });

        // Handler para NotFoundHttpException em rotas scoped
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('games/*')) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Recurso não encontrado.',
                        'type' => 'error',
                    ], 404);
                }

                return response()->view('errors.404-scoped', [
                    'message' => 'Esta partida não foi encontrada ou não pertence a você.',
                ], 404);
            }

            return null;
        });
    })->create();
