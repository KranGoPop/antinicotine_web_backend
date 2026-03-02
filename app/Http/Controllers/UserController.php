<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserChangePasswordRequest;
use App\Http\Requests\UserUpdateRequest;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    use ApiResponse;

    public function update(UserUpdateRequest $request)
    {
        $user = $request->user();
        $user->update($request->validated());
        return $this->ok(
            'OK', 
            __('routes/user.data.changed'), 
            ['user' => $user]
        );
    }

    public function updatePassword(UserChangePasswordRequest $request) {
        $user = $request->user();
        $user->update([
            'password' => Hash::make($request->new_password)
        ]);
        return $this->ok(
            'OK',
            __('routes/user.password.changed'),
        );
    }
}
