<?php
// =====================================================================
// E-POSTA DOĞRULAMALI (OTP) YOLCU KAYIT VE GİRİŞ API'Sİ (backend/api/auth.php)
// =====================================================================
// SMTP KURULUM NOTU (Gerçek E-posta Gönderimi İçin):
// 1. Gmail kullanıyorsanız Google Hesabım -> Güvenlik -> 2 Adımlı Doğrulama açın.
// 2. "Uygulama Şifreleri" (App Passwords) kısmından 16 haneli şifre oluşturun.
// 3. Aşağıdaki $SMTP_USER ve $SMTP_PASS alanlarına bilgilerinizi yazın.
// 4. Yerel testte SMTP olmadan denemek isterseniz $LOCAL_TEST_LOG = true yapın;
//    kod ekranda gösterilmez, yalnızca backend/logs/mail_log.txt dosyasına yazılır.
// =====================================================================

// --- KOLAYCA DÜZENLENEBİLİR SMTP VE TEST AYARLARI ---
$SMTP_AYARLARI = [
    'host' => 'smtp.gmail.com',     // SMTP sunucu adresi (örn. smtp.gmail.com)
    'port' => 587,                  // 587 (STARTTLS) veya 465 (SSL)
    'user' => '',                   // Gönderici e-posta adresiniz (örn. adiniz@gmail.com)
    'pass' => '',                   // 16 haneli Gmail Uygulama Şifresi
    'from_name' => 'Ercan Havalimanı (ECN)'
];

// Yalnızca yerel testte true yapılırsa kodu backend/logs/mail_log.txt dosyasına yazar
$LOCAL_TEST_LOG = false;

// --- CORS VE PHP OTURUM (SESSION) AYARLARI ---
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

// Vite (localhost:4141) ile PHP (localhost:8080) arasında oturum çerezinin çalışması için
$gelen_origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($gelen_origin !== '') {
    header("Access-Control-Allow-Origin: {$gelen_origin}");
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Yalnızca POST isteği kabul edilir.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Geçici doğrulama kodunu ve deneme hakkını saklamak için PHP oturumunu başlat
session_start();

require_once __DIR__ . '/../helpers/db.php';
require_once __DIR__ . '/../helpers/mail_gonder.php';

$USERS_JSON_DOSYASI = __DIR__ . '/../data/users.json';
$LOG_DOSYASI = __DIR__ . '/../logs/mail_log.txt';

// =====================================================================
// YARDIMCI FONKSİYONLAR
// =====================================================================

// backend/data/users.json dosyasını okuyup kullanıcı dizisini döndürür
function jsonKullanicilariOku($dosyaYolu) {
    if (!file_exists($dosyaYolu)) {
        return [];
    }

    $icerik = file_get_contents($dosyaYolu);
    $liste = json_decode($icerik, true);
    return is_array($liste) ? $liste : [];
}

// Kullanıcı listesini düzenli JSON formatında backend/data/users.json dosyasına yazar
function jsonKullanicilariKaydet($dosyaYolu, $liste) {
    $klasor = dirname($dosyaYolu);
    if (!is_dir($klasor)) {
        mkdir($klasor, 0777, true);
    }

    $jsonMetni = json_encode(array_values($liste), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($dosyaYolu, $jsonMetni) !== false;
}

// 1. E-POSTA FORMATI VE ALAN ADI MX KAYDI KONTROLÜ
// Geçersiz formatı ve mail alamayan sahte domainleri (örn. @olmayandomain123.com) engeller.
function epostaGecerliVeAktifMi($eposta) {
    if (!filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $parcalar = explode('@', $eposta);
    $domain = end($parcalar);

    if ($domain === '' || !checkdnsrr($domain, 'MX')) {
        return false;
    }

    return true;
}

// 2. ÇİFT KAYIT (MÜKERRER E-POSTA) KONTROLÜ
// Hem data/users.json hem de bağlıysa PostgreSQL users tablosunda büyük/küçük harf duyarsız kontrol yapar.
function epostaKayitliMi($eposta, $jsonDosyasi, $pdo) {
    // Önce data/users.json içinde ara
    $jsonKullanicilar = jsonKullanicilariOku($jsonDosyasi);
    foreach ($jsonKullanicilar as $kullanici) {
        if (strtolower(trim($kullanici['email'] ?? '')) === $eposta) {
            return true;
        }
    }

    // PostgreSQL bağlantısı aktifse users tablosunda da kontrol et
    if ($pdo !== null) {
        try {
            $kontrol = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = :email');
            $kontrol->execute([':email' => $eposta]);
            if ($kontrol->fetch()) {
                return true;
            }
        } catch (PDOException $e) {
            // Veritabanı hatasında JSON kontrolü yeterli kabul edilir
        }
    }

    return false;
}

// 3. DOĞRULANMIŞ KULLANICIYI KAYDETME (data/users.json + PostgreSQL users)
function dogrulanmisKullaniciyiKaydet($adSoyad, $eposta, $sifreHash, $jsonDosyasi, $pdo) {
    $kayitTarihi = date('Y-m-d H:i:s');

    // data/users.json dosyasına ekle
    $jsonKullanicilar = jsonKullanicilariOku($jsonDosyasi);
    $jsonKullanicilar[] = [
        'id' => uniqid('usr_'),
        'name' => $adSoyad,
        'email' => $eposta,
        'password_hash' => $sifreHash,
        'phone' => '',
        'birth_date' => '',
        'city' => '',
        'created_at' => $kayitTarihi
    ];
    $jsonBasarili = jsonKullanicilariKaydet($jsonDosyasi, $jsonKullanicilar);

    // PostgreSQL veritabanı açıksa users tablosuna da kaydet (DBeaver ve Admin Paneli için)
    if ($pdo !== null) {
        try {
            $ekle = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :hash)'
            );
            $ekle->execute([
                ':name' => $adSoyad,
                ':email' => $eposta,
                ':hash' => $sifreHash
            ]);
        } catch (PDOException $e) {
            // DB kaydı başarısız olursa JSON kaydı devam eder
        }
    }

    return $jsonBasarili;
}

// 4. DOĞRULAMA KODUNU E-POSTA İLE GÖNDERME (VEYA YEREL TEST LOGUNA YAZMA)
function dogrulamaKoduMailGonder($adSoyad, $eposta, $kod, $smtpAyarlari, $yerelLogAcik, $logDosyasi) {
    $konu = 'Ercan Havalimanı (ECN) - 6 Haneli Doğrulama Kodunuz';
    $mesaj = "Merhaba {$adSoyad},\n\n"
        . "Ercan Havalimanı (ECN) üyelik işleminizi tamamlamak için 6 haneli doğrulama kodunuz:\n\n"
        . "{$kod}\n\n"
        . "Bu kod 5 dakika boyunca geçerlidir.\n"
        . "Bu işlemi siz başlatmadıysanız bu e-postayı dikkate almayabilirsiniz.\n\n"
        . "İyi yolculuklar dileriz,\n"
        . "Ercan Havalimanı (ECN) Bilgi Sistemi";

    // Gerçek SMTP ayarları girilmişse SMTP üzerinden e-posta gönder
    if ($smtpAyarlari['user'] !== '' && $smtpAyarlari['pass'] !== '') {
        return smtpEpostaGonder($smtpAyarlari, $eposta, $konu, $mesaj);
    }

    // Yalnızca $LOCAL_TEST_LOG = true yapıldığında yerel test log dosyasına yaz (ekrana asla dönülmez)
    if ($yerelLogAcik === true) {
        $klasor = dirname($logDosyasi);
        if (!is_dir($klasor)) {
            mkdir($klasor, 0777, true);
        }
        $logSatiri = '[' . date('Y-m-d H:i:s') . "] Alıcı: {$eposta} | Ad: {$adSoyad} | Kod: {$kod}\n";
        return file_put_contents($logDosyasi, $logSatiri, FILE_APPEND) !== false;
    }

    return false;
}

// 5. E-POSTA İLE KULLANICI BULMA (PostgreSQL öncelikli, yoksa data/users.json)
function kullaniciEpostaIleBul($eposta, $jsonDosyasi, $pdo) {
    if ($pdo !== null) {
        try {
            $sorgu = $pdo->prepare(
                'SELECT id, name, email, password_hash, phone, birth_date, city
                 FROM users
                 WHERE LOWER(email) = :email'
            );
            $sorgu->execute([':email' => $eposta]);
            $kayit = $sorgu->fetch();
            if ($kayit) {
                return $kayit;
            }
        } catch (PDOException $e) {
            // Veritabanı kapalıysa JSON'dan devam et
        }
    }

    $jsonKullanicilar = jsonKullanicilariOku($jsonDosyasi);
    foreach ($jsonKullanicilar as $k) {
        if (strtolower(trim($k['email'] ?? '')) === $eposta) {
            return $k;
        }
    }

    return null;
}

// 6. PROFİL BİLGİLERİNİ GÜNCELLEME (PostgreSQL users + data/users.json)
function kullaniciProfilGuncelle($eposta, $adSoyad, $telefon, $dogumTarihi, $sehir, $jsonDosyasi, $pdo) {
    $guncellendi = false;

    if ($pdo !== null) {
        try {
            $sorgu = $pdo->prepare(
                'UPDATE users
                 SET name = :name, phone = :phone, birth_date = :birth_date, city = :city
                 WHERE LOWER(email) = :email'
            );
            $sorgu->execute([
                ':name' => $adSoyad,
                ':phone' => $telefon,
                ':birth_date' => $dogumTarihi,
                ':city' => $sehir,
                ':email' => $eposta
            ]);
            if ($sorgu->rowCount() > 0) {
                $guncellendi = true;
            }
        } catch (PDOException $e) {
            // Veritabanı hatasında JSON güncellemesi denenir
        }
    }

    $jsonKullanicilar = jsonKullanicilariOku($jsonDosyasi);
    foreach ($jsonKullanicilar as &$k) {
        if (strtolower(trim($k['email'] ?? '')) === $eposta) {
            $k['name'] = $adSoyad;
            $k['phone'] = $telefon;
            $k['birth_date'] = $dogumTarihi;
            $k['city'] = $sehir;
            $guncellendi = true;
            break;
        }
    }
    unset($k);
    jsonKullanicilariKaydet($jsonDosyasi, $jsonKullanicilar);

    return $guncellendi;
}

// 7. KULLANICI ŞİFRESİNİ GÜNCELLEME (PostgreSQL users + data/users.json)
function kullaniciSifreGuncelle($eposta, $yeniHash, $jsonDosyasi, $pdo) {
    $guncellendi = false;

    if ($pdo !== null) {
        try {
            $sorgu = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE LOWER(email) = :email');
            $sorgu->execute([':hash' => $yeniHash, ':email' => $eposta]);
            if ($sorgu->rowCount() > 0) {
                $guncellendi = true;
            }
        } catch (PDOException $e) {
            // JSON yedeğine devam et
        }
    }

    $jsonKullanicilar = jsonKullanicilariOku($jsonDosyasi);
    foreach ($jsonKullanicilar as &$k) {
        if (strtolower(trim($k['email'] ?? '')) === $eposta) {
            $k['password_hash'] = $yeniHash;
            $guncellendi = true;
            break;
        }
    }
    unset($k);
    jsonKullanicilariKaydet($jsonDosyasi, $jsonKullanicilar);

    return $guncellendi;
}

// =====================================================================
// İSTEK GÖVDESİNİ OKU VE İŞLEME YÖNLENDİR
// =====================================================================
$gelen_veri = json_decode(file_get_contents('php://input'), true);
if (!is_array($gelen_veri)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Geçersiz istek verisi.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$islem = $gelen_veri['action'] ?? '';
$pdo = dbBaglan();

// =====================================================================
// ADIM 1: FORM DOĞRULAMA + 6 HANELİ KOD ÜRETME VE GÖNDERME (send_code)
// =====================================================================
if ($islem === 'send_code') {
    $ad_soyad = trim($gelen_veri['name'] ?? '');
    $eposta = strtolower(trim($gelen_veri['email'] ?? ''));
    $sifre = (string) ($gelen_veri['password'] ?? '');
    $sifre_tekrar = (string) ($gelen_veri['password_confirm'] ?? '');

    // Temel alan kontrolleri
    if ($ad_soyad === '' || $eposta === '' || $sifre === '' || $sifre_tekrar === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Lütfen tüm alanları eksiksiz doldurun.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (strlen($sifre) < 6) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Şifre en az 6 karakter olmalıdır.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($sifre !== $sifre_tekrar) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Şifreler birbiriyle eşleşmiyor.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // E-posta formatı ve alan adı MX kaydı doğrulaması
    if (!epostaGecerliVeAktifMi($eposta)) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'message' => 'Geçersiz veya var olmayan bir e-posta adresi girdiniz.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Aynı e-posta ile çift kayıt engeli
    if (epostaKayitliMi($eposta, $USERS_JSON_DOSYASI, $pdo)) {
        http_response_code(409);
        echo json_encode([
            'ok' => false,
            'message' => 'Bu e-posta adresi ile daha önce kayıt olunmuş.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Güvenli 6 haneli rastgele doğrulama kodu (OTP) üret ve şifreyi hashle
    $dogrulama_kodu = (string) random_int(100000, 999999);
    $sifre_hash = password_hash($sifre, PASSWORD_DEFAULT);

    // Kodu e-posta ile gönder; gönderilemezse kayıt adımına geçmeye izin verme
    $mail_gonderildi = dogrulamaKoduMailGonder(
        $ad_soyad,
        $eposta,
        $dogrulama_kodu,
        $SMTP_AYARLARI,
        $LOCAL_TEST_LOG,
        $LOG_DOSYASI
    );

    if (!$mail_gonderildi) {
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'message' => 'Doğrulama e-postası gönderilemedi. Lütfen sunucudaki SMTP e-posta ayarlarını kontrol edin.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Kullanıcı henüz data/users.json'a kaydedilmez; geçici bilgiler PHP oturumunda 5 dk tutulur
    $_SESSION['pending_register'] = [
        'name' => $ad_soyad,
        'email' => $eposta,
        'password_hash' => $sifre_hash,
        'code' => $dogrulama_kodu,
        'expires_at' => time() + (5 * 60),
        'attempts_left' => 5
    ];

    echo json_encode([
        'ok' => true,
        'email' => $eposta,
        'message' => "{$eposta} adresine 6 haneli doğrulama kodu gönderildi."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// =====================================================================
// ADIM 2: 6 HANELİ KODU DOĞRULAMA VE KAYDI TAMAMLAMA (verify_register)
// =====================================================================
if ($islem === 'verify_register') {
    $girilen_kod = trim((string) ($gelen_veri['code'] ?? ''));

    // Oturumda bekleyen bir kayıt isteği yoksa hata döndür
    if (empty($_SESSION['pending_register'])) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'message' => 'Kodun süresi doldu veya çok fazla hatalı deneme yapıldı. Lütfen yeni kod isteyin.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $bekleyen = $_SESSION['pending_register'];

    // 5 dakikalık süre dolduysa veya deneme hakkı bittiyse geçici oturumu sil
    if (time() > (int) $bekleyen['expires_at'] || (int) $bekleyen['attempts_left'] <= 0) {
        unset($_SESSION['pending_register']);
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'message' => 'Kodun süresi doldu veya çok fazla hatalı deneme yapıldı. Lütfen yeni kod isteyin.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Kod eşleşmiyorsa deneme hakkını azalt ve kullanıcıyı KESİNLİKLE kaydetme
    if (!hash_equals((string) $bekleyen['code'], $girilen_kod)) {
        $_SESSION['pending_register']['attempts_left'] = (int) $bekleyen['attempts_left'] - 1;
        $kalan_hak = $_SESSION['pending_register']['attempts_left'];

        if ($kalan_hak <= 0) {
            unset($_SESSION['pending_register']);
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'expired' => true,
                'message' => 'Kodun süresi doldu veya çok fazla hatalı deneme yapıldı. Lütfen yeni kod isteyin.'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'attempts_left' => $kalan_hak,
            'message' => "Doğrulama kodu hatalı. Lütfen e-postanızı kontrol edip tekrar deneyin. (Kalan hak: {$kalan_hak})"
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Kod doğru: son kez çift kayıt kontrolü yap
    if (epostaKayitliMi($bekleyen['email'], $USERS_JSON_DOSYASI, $pdo)) {
        unset($_SESSION['pending_register']);
        http_response_code(409);
        echo json_encode([
            'ok' => false,
            'message' => 'Bu e-posta adresi ile daha önce kayıt olunmuş.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Kullanıcıyı data/users.json dosyasına ve PostgreSQL veritabanına kaydet
    $kaydedildi = dogrulanmisKullaniciyiKaydet(
        $bekleyen['name'],
        $bekleyen['email'],
        $bekleyen['password_hash'],
        $USERS_JSON_DOSYASI,
        $pdo
    );

    if (!$kaydedildi) {
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'message' => 'Kayıt dosyasına yazılırken bir hata oluştu.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $kayitli_eposta = $bekleyen['email'];
    unset($_SESSION['pending_register']);

    echo json_encode([
        'ok' => true,
        'email' => $kayitli_eposta,
        'message' => 'Kayıt başarıyla tamamlandı, şimdi giriş yapabilirsiniz.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// =====================================================================
// ADIM 3: YOLCU GİRİŞİ (login) - password_verify() İLE DOĞRULAMA
// =====================================================================
if ($islem === 'login') {
    $eposta = strtolower(trim($gelen_veri['email'] ?? ''));
    $sifre = (string) ($gelen_veri['password'] ?? '');

    if ($eposta === '' || $sifre === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Lütfen e-posta ve şifre alanlarını doldurun.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $bulunan_kullanici = kullaniciEpostaIleBul($eposta, $USERS_JSON_DOSYASI, $pdo);

    if (!$bulunan_kullanici || !password_verify($sifre, $bulunan_kullanici['password_hash'] ?? '')) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'E-posta veya şifre hatalı.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $_SESSION['user_email'] = strtolower(trim($bulunan_kullanici['email']));

    echo json_encode([
        'ok' => true,
        'user' => [
            'id' => $bulunan_kullanici['id'],
            'name' => $bulunan_kullanici['name'],
            'email' => $bulunan_kullanici['email'],
            'phone' => $bulunan_kullanici['phone'] ?? '',
            'birth_date' => $bulunan_kullanici['birth_date'] ?? '',
            'city' => $bulunan_kullanici['city'] ?? ''
        ]
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// =====================================================================
// ADIM 4: PROFİL BİLGİLERİNİ GETİRME (get_profile)
// =====================================================================
if ($islem === 'get_profile') {
    $eposta = strtolower(trim($_SESSION['user_email'] ?? ($gelen_veri['email'] ?? '')));

    if ($eposta === '') {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'Profil bilgileri için önce giriş yapmalısınız.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $kullanici = kullaniciEpostaIleBul($eposta, $USERS_JSON_DOSYASI, $pdo);
    if (!$kullanici) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Kullanıcı kaydı bulunamadı.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'user' => [
            'id' => $kullanici['id'],
            'name' => $kullanici['name'],
            'email' => $kullanici['email'],
            'phone' => $kullanici['phone'] ?? '',
            'birth_date' => $kullanici['birth_date'] ?? '',
            'city' => $kullanici['city'] ?? ''
        ]
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// =====================================================================
// ADIM 5: PROFİL BİLGİLERİNİ GÜNCELLEME (update_profile)
// =====================================================================
if ($islem === 'update_profile') {
    $eposta = strtolower(trim($_SESSION['user_email'] ?? ($gelen_veri['email'] ?? '')));
    $ad_soyad = trim($gelen_veri['name'] ?? '');
    $telefon = trim($gelen_veri['phone'] ?? '');
    $dogum_tarihi = trim($gelen_veri['birth_date'] ?? '');
    $sehir = trim($gelen_veri['city'] ?? '');

    if ($eposta === '') {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'Profilinizi güncellemek için giriş yapmalısınız.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($ad_soyad === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Ad Soyad alanı boş bırakılamaz.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($telefon !== '' && !preg_match('/^[0-9+\-\s()]{7,25}$/', $telefon)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Lütfen geçerli bir telefon numarası girin.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $guncellendi = kullaniciProfilGuncelle($eposta, $ad_soyad, $telefon, $dogum_tarihi, $sehir, $USERS_JSON_DOSYASI, $pdo);
    if (!$guncellendi) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Kullanıcı profili güncellenemedi.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $guncel_kullanici = kullaniciEpostaIleBul($eposta, $USERS_JSON_DOSYASI, $pdo);

    echo json_encode([
        'ok' => true,
        'message' => 'Profil bilgileriniz başarıyla güncellendi.',
        'user' => [
            'id' => $guncel_kullanici['id'],
            'name' => $guncel_kullanici['name'],
            'email' => $guncel_kullanici['email'],
            'phone' => $guncel_kullanici['phone'] ?? '',
            'birth_date' => $guncel_kullanici['birth_date'] ?? '',
            'city' => $guncel_kullanici['city'] ?? ''
        ]
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// =====================================================================
// ADIM 6: ŞİFRE DEĞİŞTİRME (change_password)
// =====================================================================
if ($islem === 'change_password') {
    $eposta = strtolower(trim($_SESSION['user_email'] ?? ($gelen_veri['email'] ?? '')));
    $mevcut_sifre = (string) ($gelen_veri['current_password'] ?? '');
    $yeni_sifre = (string) ($gelen_veri['new_password'] ?? '');
    $yeni_sifre_tekrar = (string) ($gelen_veri['new_password_confirm'] ?? '');

    if ($eposta === '') {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'Şifre değiştirmek için giriş yapmalısınız.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($mevcut_sifre === '' || $yeni_sifre === '' || $yeni_sifre_tekrar === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Lütfen tüm şifre alanlarını doldurun.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (strlen($yeni_sifre) < 6) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Yeni şifre en az 6 karakter olmalıdır.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($yeni_sifre !== $yeni_sifre_tekrar) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Yeni şifreler birbiriyle eşleşmiyor.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $kullanici = kullaniciEpostaIleBul($eposta, $USERS_JSON_DOSYASI, $pdo);
    if (!$kullanici || !password_verify($mevcut_sifre, $kullanici['password_hash'] ?? '')) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'Mevcut şifreniz hatalı.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $yeni_hash = password_hash($yeni_sifre, PASSWORD_DEFAULT);
    kullaniciSifreGuncelle($eposta, $yeni_hash, $USERS_JSON_DOSYASI, $pdo);

    echo json_encode([
        'ok' => true,
        'message' => 'Şifreniz başarıyla güncellendi.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// =====================================================================
// ADIM 7: ÇIKIŞ YAPMA (logout)
// =====================================================================
if ($islem === 'logout') {
    unset($_SESSION['user_email']);
    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'message' => 'Geçersiz işlem türü.'], JSON_UNESCAPED_UNICODE);
