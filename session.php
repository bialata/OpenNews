<?php
// Prevent session initialization errors if already started elsewhere
if (session_status() === PHP_SESSION_NONE) {
    
    // Automatically detect HTTPS so secure cookies work in production and local dev
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') 
             || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

    session_set_cookie_params([
        'lifetime' => 0,          // Expires when the browser closes
        'path'     => '/',        // Available across the entire domain
        'domain'   => '',         // Defaults to the current hostname
        'secure'   => $isSecure,  // Sends cookie only over HTTPS when enabled
        'httponly' => true,       // Prevents client-side JS from reading the session cookie
        'samesite' => 'Lax'       // Blocks session cookies on cross-site POSTs (CSRF protection)
    ]);

    session_start();
}