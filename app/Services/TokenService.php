<?php

namespace App\Services;

use App\Models\User;

class TokenService
{
    public static function issue(User $user, string $device = 'pwa'): array
    {
        $accessExp  = now()->addMinutes(config('token.access_minutes'));
        $refreshExp = now()->addDays(config('token.refresh_days'));

        // опционально: гасим старые токены этого девайса
        $user->tokens()->where('name', 'like', "access:$device")->delete();
        $user->tokens()->where('name', 'like', "refresh:$device")->delete();

        $access = $user->createToken("access:$device", ['access'], $accessExp);
        $refresh = $user->createToken("refresh:$device", ['refresh'], $refreshExp);

        return [
            'access_token'  => $access->plainTextToken,
            'access_expires_at'  => $accessExp->toIso8601String(),
            'refresh_token' => $refresh->plainTextToken,
            'refresh_expires_at' => $refreshExp->toIso8601String(),
            'token_type' => 'Bearer',
        ];
    }

    public static function rotateFromRefresh(User $user, string $device = 'pwa'): array
    {
        return self::issue($user, $device);
    }

    public static function revokeDevice(User $user, string $device = 'pwa'): void
    {
        $user->tokens()->where('name', 'like', "%:$device")->delete();
    }
}