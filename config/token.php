<?php
return [
    'access_minutes' => (int)env('TOKEN_ACCESS_MINUTES', 60),
    'refresh_days'   => (int)env('TOKEN_REFRESH_DAYS', 30),
];