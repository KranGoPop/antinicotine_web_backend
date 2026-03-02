<?php

use App\Exceptions\AccessTokenExpiredException;
use App\Http\Middleware\EnsureToken;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'auth.sanctum' => EnsureFrontendRequestsAreStateful::class,
            'abilities'    => CheckAbilities::class,
            'ability'      => CheckForAnyAbility::class,
            'ensure.token' => EnsureToken::class,
        ]);
        $middleware->priority([
            EnsureToken::class,
            Authenticate::class,
            // (опционально) прочие приоритетные, если у тебя есть
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Illuminate\Http\Request $request) {
            // Всегда JSON для api/*:
            $isApi = $request->is('api/*');
            if (!$isApi && !$request->expectsJson()) return null;

            $debug = (bool) config('app.debug');
            $rid   = (string) Illuminate\Support\Str::ulid();

            $httpStatus = $e instanceof Symfony\Component\HttpKernel\Exception\HttpExceptionInterface ? $e->getStatusCode() : null;

            $respond = function (string $code, string $message, int $status, array $errors = []) use ($e, $rid, $debug) {
                $body = [
                    'code'       => $code,
                    'message'    => $message,
                    'errors'     => $errors ?: (object)[],
                    'request_id' => $rid,
                ];
                if ($debug && $status < 500) {
                    $body['debug'] = [
                        'exception' => class_basename($e),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ];
                }
                return response()
                    ->json($body, $status)
                    ->header('X-Request-Id', $rid)
                    ->header('Content-Type', 'application/json');
            };

            $withWwwAuth = fn($resp, string $err, string $desc) =>
            $resp->header('WWW-Authenticate', sprintf('Bearer error="%s", error_description="%s"', $err, $desc));


            // 422
            if ($e instanceof Illuminate\Validation\ValidationException) {
                return $respond('COMMON.VALIDATION_ERROR', 'Validation failed', 422, $e->errors());
            }

            // 400: битый JSON
            if ($e instanceof JsonException || $e instanceof Symfony\Component\HttpKernel\Exception\BadRequestHttpException || $httpStatus == 400) {
                return $respond('COMMON.BAD_REQUEST', 'Bad request', 400);
            }

            // 401/403
            // 401: токен истёк (наш кастом)
            if ($e instanceof AccessTokenExpiredException) {
                return $respond('AUTH.TOKEN_EXPIRED', 'Access token expired', 401)
                    ->header('WWW-Authenticate', $e->wwwAuthenticateHeader())
                    ->header('Cache-Control', 'no-store');
            }

            // 401: нет/битый токен или guard не аутентифицировал
            if ($e instanceof AuthenticationException || $httpStatus === 401) {
                return $respond('AUTH.UNAUTHENTICATED', 'Unauthenticated', 401)
                    ->header('WWW-Authenticate', 'Bearer error="invalid_token", error_description="The access token is invalid or missing"')
                    ->header('Cache-Control', 'no-store');
            }

            // 403: есть юзер, но прав не хватает
            if ($e instanceof AuthorizationException || $httpStatus === 403) {
                return $respond('AUTH.FORBIDDEN', 'Forbidden', 403);
            }

            // 404/405
            if (
                $e instanceof Symfony\Component\HttpKernel\Exception\NotFoundHttpException
                || $e instanceof Illuminate\Database\Eloquent\ModelNotFoundException
                || $httpStatus == 404
            ) {
                return $respond('COMMON.NOT_FOUND', 'Not found', 404);
            }
            if ($e instanceof Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException || $httpStatus == 405) {
                return $respond('COMMON.METHOD_NOT_ALLOWED', 'Method not allowed', 405);
            }

            // 413: слишком большой payload
            if ($e instanceof Illuminate\Http\Exceptions\PostTooLargeException || $httpStatus == 413) {
                return $respond('COMMON.PAYLOAD_TOO_LARGE', 'Payload too large', 413);
            }

            // 419: CSRF/expired session (если вдруг затронет)
            if ($e instanceof Illuminate\Session\TokenMismatchException || $httpStatus == 419) {
                return $respond('COMMON.CSRF_MISMATCH', 'CSRF token mismatch', 419);
            }

            // 429: лимиты (с Retry-After)
            if ($e instanceof Illuminate\Http\Exceptions\ThrottleRequestsException) {
                return $respond('COMMON.TOO_MANY_REQUESTS', 'Too many requests', 429)
                    ->header('Retry-After', (string) max(1, (int) $e->getHeaders()['Retry-After'] ?? 1));
            }

            // DB-ошибки скрываем
            if ($e instanceof Illuminate\Database\QueryException) {
                return $respond('COMMON.DB_ERROR', 'Database error', 500);
            }

            // Прочие HTTP
            if ($e instanceof Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                $msg = $httpStatus >= 500 ? 'Server error' : 'HTTP error';
                return $respond("SOME_HTTP.$httpStatus", $msg, $httpStatus);
            }

            // 503: maintenance mode
            // if ($e instanceof Maintenance) {
            //     return $respond('COMMON.MAINTENANCE', 'Service unavailable (maintenance)', 503);
            // }

            // Фолбэк 500
            Illuminate\Support\Facades\Log::error('Unhandled exception', [
                'request_id' => $rid,
                'path' => $request->path(),
                'user_id' => optional($request->user())->id,
                'code' => $e->getCode(),
                'message' => $e->getMessage(),
            ]);

            return $respond('COMMON.INTERNAL_ERROR', 'Internal server error', 500);
        });
    })->create();
