<?php

namespace App\Http\Middleware;

use App\Exceptions\AccessTokenExpiredException;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;


class EnsureToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $kind = 'access')
    {
        // 1) Берём Bearer
        $bearer = $request->bearerToken();
        if (!$bearer) {
            \Illuminate\Support\Facades\Log::info("'Unauthenticated', ['sanctum']");
            throw new AuthenticationException('Unauthenticated', ['sanctum']);
        }

        // 2) Ищем PAT (Sanctum хранит хэш — findToken сам проверит)
        $pat = PersonalAccessToken::findToken($bearer);
        if (!$pat) {
            // нет такого токена / битый — это 401
            throw new AuthenticationException('Unauthenticated', ['sanctum']);
        }

        // 3) Срок
        if ($pat->expires_at && now()->greaterThan($pat->expires_at)) {
            throw new AccessTokenExpiredException(); // 401 AUTH.TOKEN_EXPIRED
        }

        // 4) Ability
        $required = $kind === 'refresh' ? 'refresh' : 'access';
        if (!$pat->can($required)) {
            // аутентифицирован, но прав нет — это 403
            throw new AuthorizationException('Forbidden');
        }

        // Ничего не аутентифицируем сами — это сделает 'auth:sanctum' следующим шагом
        return $next($request);
    }
}
