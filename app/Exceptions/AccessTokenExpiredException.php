<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;

class AccessTokenExpiredException extends AuthenticationException
{
    public function __construct(string $message = 'Access token expired')
    {
        parent::__construct($message, ['sanctum']);
    }

    public function wwwAuthenticateHeader(): string
    {
        // RFC 6750
        return 'Bearer error="invalid_token", error_description="The access token expired"';
    }
}
