<?php
require_once __DIR__.'/../app/Support/spatie_permission_compat.php';


use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Spatie\Permission\Exceptions\UnauthorizedException as SpatieUnauthorizedException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $redirectUnauthorized = function (Request $request) {
            $message = "Action non autorisee pour votre profil.";

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            $routeName = $request->route()?->getName();
            $targetRoute = null;

            if (is_string($routeName) && str_contains($routeName, '.')) {
                $prefix = explode('.', $routeName)[0];
                $candidate = $prefix.'.index';

                if ($candidate !== $routeName && Route::has($candidate)) {
                    $targetRoute = $candidate;
                }
            }

            if (! $targetRoute) {
                $firstSegment = $request->segment(1);
                if (is_string($firstSegment) && $firstSegment !== '') {
                    $candidate = $firstSegment.'.index';
                    if (Route::has($candidate)) {
                        $targetRoute = $candidate;
                    }
                }
            }

            if ($targetRoute) {
                return redirect()->route($targetRoute)->with('error', $message);
            }

            if (Route::has('dashboard')) {
                return redirect()->route('dashboard')->with('error', $message);
            }

            return redirect('/')->with('error', $message);
        };

        $exceptions->render(function (AuthorizationException $e, Request $request) use ($redirectUnauthorized) {
            return $redirectUnauthorized($request);
        });

        $exceptions->render(function (SpatieUnauthorizedException $e, Request $request) use ($redirectUnauthorized) {
            return $redirectUnauthorized($request);
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) use ($redirectUnauthorized) {
            return $redirectUnauthorized($request);
        });
    })->create();

