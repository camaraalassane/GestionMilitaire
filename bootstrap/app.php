<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\EnforceInactivityTimeout::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
            \App\Http\Middleware\SecurityHeadersMiddleware::class,
        ]);

        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'super_admin' => \App\Http\Middleware\SuperAdminMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, \Throwable $exception, Request $request) {
            if ($response->getStatusCode() === 419) {
                $loginPath = route('login', absolute: false);

                if ($request->expectsJson() && !$request->header('X-Inertia')) {
                    return response()->json([
                        'message' => 'Votre session a expiré. Veuillez actualiser la page.',
                        'redirect' => $loginPath,
                    ], 419);
                }

                if ($request->routeIs('login', 'password.*')) {
                    $request->session()->flash('error', 'La page a été actualisée, veuillez vous reconnecter.');

                    if ($request->header('X-Inertia')) {
                        return Inertia::location($loginPath);
                    }

                    return redirect($loginPath);
                }

                if (!$request->user()) {
                    if ($request->header('X-Inertia')) {
                        return Inertia::location($loginPath);
                    }

                    return redirect($loginPath)
                        ->with('error', 'Votre session a expiré. Veuillez vous reconnecter.');
                }

                return back()->with('error', 'La page a expiré, veuillez réessayer.');
            }

            return $response;
        });
    })->create();
