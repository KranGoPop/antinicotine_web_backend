<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\TokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;


class AuthController extends Controller
{
    use ApiResponse;

    public function login(LoginRequest $r)
    {
        $data = $r->validated();

        $device = $data['device_id'] ?? 'pwa';
        $user   = User::where('email', $data['email'])->first();
        $created = false;

        if (!$user) {
            // создаём пользователя
            $user = User::create([
                'name'     => 'user_' . Str::random(8),
                'email'    => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            $created = true;
        } else {
            if (!Hash::check($data['password'], $user->password)) {
                return $this->fail('AUTH.INVALID_CREDENTIALS', 'Invalid email or password', 401);
            }
        }

        $tokens = TokenService::issue($user, $device);

        return $this->ok(
            $created ? 'AUTH.USER_CREATED' : 'AUTH.LOGIN_SUCCESS',
            $created ? 'User created and logged in' : 'Logged in',
            [
                'user'   => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
                ...$tokens,
            ],
            $created ? 201 : 200
        );
    }

    public function logout(Request $r)
    {
        $data = $r->validate(['device_id' => 'sometimes|string|max:64']);
        $device = $data['device_id'] ?? 'pwa';

        // удаляем текущий access-токен
        $r->user()?->currentAccessToken()?->delete();

        // и все refresh для этого девайса
        TokenService::revokeDevice($r->user(), $device);

        return $this->ok('AUTH.LOGOUT_SUCCESS', 'Logged out');
    }

    /**
     * Обновление токенов по refresh-токену.
     * Требует Authorization: Bearer <refresh_token>
     * и способность "refresh".
     */
    public function refresh(Request $r)
    {
        $data = $r->validate(['device_id' => 'sometimes|string|max:64']);
        $device = $data['device_id'] ?? 'pwa';

        // текущий токен — это refresh (проверяется мидлварью abilities:refresh)
        $token = $r->user()?->currentAccessToken();
        if (!$token) {
            return $this->fail('AUTH.UNAUTHENTICATED', 'Unauthenticated', 401);
        }

        // одноразовость refresh: удаляем использованный
        $token->delete();

        $tokens = TokenService::rotateFromRefresh($r->user(), $device);

        return $this->ok('AUTH.TOKEN_REFRESHED', 'Tokens refreshed', $tokens);
    }
}
