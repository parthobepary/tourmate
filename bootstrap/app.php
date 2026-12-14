<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Support\ErrorScreen;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\ServiceUnavailableHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // A missing page or a broken one gets a real screen rather than
        // Laravel's default error page.
        $exceptions->render(function (Throwable $throwable, Request $request) {
            // Somebody who is not signed in is sent to the login page, not
            // shown an error, and a failed form comes back with its
            // mistakes attached. Laravel's own handler does both.
            if ($throwable instanceof AuthenticationException
                || $throwable instanceof ValidationException) {
                return null;
            }

            // A response that was already built — the rate limiter's own
            // 429, for one — carries the right status, body and headers.
            // Rendering it again would throw that away and show a plain
            // 500 in its place.
            if ($throwable instanceof HttpResponseException) {
                return null;
            }

            $status = match (true) {
                $throwable instanceof NotFoundHttpException,
                $throwable instanceof ModelNotFoundException => 404,
                $throwable instanceof AuthorizationException,
                $throwable instanceof AccessDeniedHttpException => 403,
                $throwable instanceof ServiceUnavailableHttpException => 503,
                // An abort() carries its own status. Without this a plain
                // 403 would be shown as a 500.
                $throwable instanceof HttpException => $throwable->getStatusCode(),
                default => 500,
            };

            // Every status the app can raise gets the app's own screen.
            // Anything else falls through to Laravel's default page, which
            // shows a raw exception class name to the reader.
            if ($status < 400 || $status >= 600) {
                return null;
            }

            // An API caller gets JSON. Laravel's own handler would answer
            // with the exception class name, the file and the whole stack
            // trace, so the app answers with a message of its own instead.
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => $status,
                    'message' => ErrorScreen::message($throwable, $status),
                ], $status);
            }

            if ($request->inertia()) {
                return Inertia::render('Error', [
                    'status' => $status,
                    'title' => ErrorScreen::title($status),
                    'message' => ErrorScreen::message($throwable, $status),
                ])->toResponse($request)->setStatusCode($status);
            }

            // A browser that is not asking for JSON still gets the app's
            // own error page rather than Laravel's bare one.
            return response()->view('error', [
                'status' => $status,
            ], $status);
        });
    })->create();
