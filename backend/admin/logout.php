<?php
// =====================================================================
// ADMİN OTURUM SONLANDIRMA (backend/admin/logout.php)
// Tüm oturum verilerini ve çerezini silip giriş sayfasına yönlendirir.
// =====================================================================

session_start();

// Oturum değişkenlerini temizle
$_SESSION = [];

// Tarayıcıdaki PHP oturum çerezini geçersiz kıl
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

// Sunucu tarafındaki oturumu tamamen yok et
session_destroy();

// Admin giriş sayfasına yönlendir
header('Location: login.php');
exit;
