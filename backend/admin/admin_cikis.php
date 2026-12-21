<?php

session_start();

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $parametreler = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $parametreler['path'],
        $parametreler['domain'],
        $parametreler['secure'],
        $parametreler['httponly']
    );
}

session_destroy();

header('Location: admin_giris.php');
exit;
