<?php
// =====================================================================
// YOLCU KAYIT OL VE GİRİŞ YAP API'Sİ (backend/api/auth.php)
// Yeni üye olan yolcuları PostgreSQL "users" tablosuna kaydeder (şifreler
// password_hash ile şifrelenir) ve giriş bilgilerini doğrular.
// =====================================================================

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Tarayıcı CORS ön kontrol (preflight) isteğine onay ver
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Yalnızca POST isteği kabul edilir.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/../helpers/db.php';

// Veritabanına bağlan
$pdo = dbBaglan();
if ($pdo === null) {
    http_response_code(503);
    echo json_encode([
        'ok' => false,
        'message' => 'Veritabanı bağlantısı kurulamadı. Docker servislerinin çalıştığından emin olun.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Frontend'den gelen JSON gövdesini oku
$gelen_veri = json_decode(file_get_contents('php://input'), true);
if (!is_array($gelen_veri)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Geçersiz istek verisi.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$islem = $gelen_veri['action'] ?? '';

// =====================================================================
// 0. E-POSTA KONTROLÜ (action = "check_email")
// Doğrulama kodu göndermeden önce bu e-postanın kayıtlı olup olmadığını kontrol eder.
// =====================================================================
if ($islem === 'check_email') {
    $eposta = strtolower(trim($gelen_veri['email'] ?? ''));

    if ($eposta === '' || !filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Lütfen geçerli bir e-posta adresi girin.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $kontrol = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = :email');
    $kontrol->execute([':email' => $eposta]);
    if ($kontrol->fetch()) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'Bu e-posta adresi ile daha önce kayıt olunmuş.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
    exit;
}

// =====================================================================
// 1. YENİ YOLCU KAYDI (action = "register")
// =====================================================================
if ($islem === 'register') {
    $ad_soyad = trim($gelen_veri['name'] ?? '');
    $eposta = strtolower(trim($gelen_veri['email'] ?? ''));
    $sifre = (string) ($gelen_veri['password'] ?? '');

    if ($ad_soyad === '' || $eposta === '' || $sifre === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Lütfen tüm alanları eksiksiz doldurun.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Lütfen geçerli bir e-posta adresi girin.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (strlen($sifre) < 6) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Şifre en az 6 karakter olmalıdır.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Aynı e-posta ile daha önce kayıt olunmuş mu kontrol et
    $kontrol = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = :email');
    $kontrol->execute([':email' => $eposta]);
    if ($kontrol->fetch()) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'Bu e-posta adresi ile daha önce kayıt olunmuş.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Şifreyi güvenli hash'e çevirip PostgreSQL users tablosuna ekle
    $sifre_hash = password_hash($sifre, PASSWORD_DEFAULT);
    $ekle = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :hash)'
    );
    $ekle->execute([
        ':name' => $ad_soyad,
        ':email' => $eposta,
        ':hash' => $sifre_hash
    ]);

    echo json_encode([
        'ok' => true,
        'message' => 'Kayıt başarılı! Yeni hesabınız veritabanına kaydedildi, şimdi giriş yapabilirsiniz.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// =====================================================================
// 2. YOLCU GİRİŞİ (action = "login")
// =====================================================================
if ($islem === 'login') {
    $eposta = strtolower(trim($gelen_veri['email'] ?? ''));
    $sifre = (string) ($gelen_veri['password'] ?? '');

    if ($eposta === '' || $sifre === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Lütfen e-posta ve şifre alanlarını doldurun.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // E-posta ile kullanıcıyı veritabanından çek
    $sorgu = $pdo->prepare('SELECT id, name, email, password_hash FROM users WHERE LOWER(email) = :email');
    $sorgu->execute([':email' => $eposta]);
    $kullanici = $sorgu->fetch();

    if (!$kullanici || !password_verify($sifre, $kullanici['password_hash'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'E-posta veya şifre hatalı.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'user' => [
            'id' => (int) $kullanici['id'],
            'name' => $kullanici['name'],
            'email' => $kullanici['email']
        ]
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'message' => 'Geçersiz işlem türü.'], JSON_UNESCAPED_UNICODE);
