<?php

declare(strict_types=1);

/** Creates or retrieves the anonymous browser identity used to own conversations. */
function kimia_guest_token(): string
{
    $name = 'kimia_guest';
    $token = $_COOKIE[$name] ?? '';

    if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        $token = bin2hex(random_bytes(32));
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        setcookie($name, $token, [
            'expires' => time() + (60 * 60 * 24 * 180),
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[$name] = $token;
    }

    return $token;
}
