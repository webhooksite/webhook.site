<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Sentry\Laravel\Integration;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    // Loaded without the "web" group: captured webhooks must not start sessions or require CSRF tokens.
    ->withRouting(using: function () {
        require __DIR__.'/../routes/web.php';
    })
    ->withMiddleware(function (Middleware $middleware): void {
        // TLS is often terminated by a proxy (ingress, OrbStack). Only the scheme is trusted, so senders can't spoof captured IPs.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO);

        // Captured request data must be stored exactly as received.
        $middleware->remove([
            TrimStrings::class,
            ConvertEmptyStringsToNull::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Integration::handles($exceptions);

        $exceptions->render(function (Throwable $e, Request $request) {
            if ($e instanceof ValidationException) {
                return null;
            }

            if (! ($request->ajax() || $request->wantsJson() || $request->isJson())) {
                return null;
            }

            $isHttp = $e instanceof HttpExceptionInterface;
            $sentryId = app()->bound('sentry') ? app('sentry')->getLastEventId() : null;

            $json = [
                'success' => false,
                'error' => [
                    'message' => $isHttp ? $e->getMessage() : 'An internal error occurred',
                    'id' => $sentryId ? (string) $sentryId : null,
                ],
            ];

            if ($e->getCode()) {
                $json['error']['code'] = $e->getCode();
            }

            if (config('app.debug')) {
                $json['error']['exception'] = sprintf('[%s] %s', get_class($e), $e->getMessage());
                $json['error']['trace'] = $e->getTrace();
                $json['error']['file'] = $e->getFile();
                $json['error']['line'] = $e->getLine();
            }

            return new JsonResponse(
                $json,
                $isHttp ? $e->getStatusCode() : Response::HTTP_INTERNAL_SERVER_ERROR,
                $isHttp ? $e->getHeaders() : [],
            );
        });
    })->create();
