<?php

// Oturum için güvenli CSRF token üretir veya mevcut tokenı döndürür
function csrfTokenGetir() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Formların içine eklenecek gizli CSRF token input alanını üretir
function csrfAlaniOlustur() {
    $token = htmlspecialchars(csrfTokenGetir(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

// POST isteğiyle gelen CSRF tokenını oturumdaki token ile güvenli şekilde karşılaştırır
function csrfDogrula($gelenToken) {
    if (empty($_SESSION['csrf_token']) || !is_string($gelenToken) || $gelenToken === '') {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $gelenToken);
}
