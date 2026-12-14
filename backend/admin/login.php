<?php
// =====================================================================
// ERCAN HAVALİMANI (ECN) - ADMİN GİRİŞ SAYFASI (backend/admin/login.php)
// =====================================================================

// PHP oturumunu başlat
session_start();

// Yönetici giriş bilgileri (isteğe göre buradan kolayca değiştirilebilir)
$ADMIN_KULLANICI_ADI = 'admin';
$ADMIN_SIFRE = 'admin';

// Ana sayfa adresi (Vite geliştirme sunucusu)
$ANA_SAYFA_URL = 'http://localhost:4141';

// Yönetici zaten giriş yaptıysa doğrudan admin paneline yönlendir
if (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: panel.php');
    exit;
}

$hata_mesaji = '';
$girilen_kullanici = '';

// Giriş formu POST edildiğinde kullanıcı adı ve şifreyi doğrula
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $girilen_kullanici = trim($_POST['kullanici_adi'] ?? '');
    $girilen_sifre = $_POST['sifre'] ?? '';

    if ($girilen_kullanici === $ADMIN_KULLANICI_ADI && $girilen_sifre === $ADMIN_SIFRE) {
        // Bilgiler doğru: oturum kimliğini yenile ve admin oturumunu başlat
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $ADMIN_KULLANICI_ADI;

        header('Location: panel.php');
        exit;
    } else {
        $hata_mesaji = 'Kullanıcı adı veya şifre hatalı.';
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Girişi - Ercan Havalimanı (ECN)</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/frontend/public/favicon-32x32.png?v=3">
    <link rel="icon" href="/frontend/public/favicon.ico?v=3">
    <link rel="stylesheet" href="admin_style.css">
</head>
<body>

    <main class="giris-sayfasi">
        <div class="giris-karti">
            <!-- Kart Üstünde İki Renkli Kurumsal Şerit -->
            <div class="kurumsal-serit" aria-hidden="true"></div>

            <div class="giris-kart-icerik">
                <!-- Logo ve Başlık Alanı -->
                <div class="giris-logo-alani">
                    <div class="giris-ikon" aria-hidden="true">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/>
                        </svg>
                    </div>
                    <h1>Admin Girişi</h1>
                    <p>Ercan Havalimanı (ECN) Uçuş Yönetim Paneli</p>
                </div>

                <!-- Hatalı Giriş Mesajı -->
                <?php if ($hata_mesaji !== ''): ?>
                    <div class="bildirim bildirim-hata" role="alert">
                        <?php echo htmlspecialchars($hata_mesaji, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <!-- Yönetici Giriş Formu -->
                <form method="POST" action="login.php">
                    <div class="form-grup">
                        <label for="kullanici_adi">Kullanıcı Adı</label>
                        <input
                            type="text"
                            id="kullanici_adi"
                            name="kullanici_adi"
                            class="form-kontrol"
                            value="<?php echo htmlspecialchars($girilen_kullanici, ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="Kullanıcı adınızı girin"
                            required
                            autofocus
                        >
                    </div>

                    <div class="form-grup">
                        <label for="sifre">Şifre</label>
                        <input
                            type="password"
                            id="sifre"
                            name="sifre"
                            class="form-kontrol"
                            placeholder="Şifrenizi girin"
                            required
                        >
                    </div>

                    <button type="submit" class="buton buton-lacivert buton-tam">
                        Giriş Yap
                    </button>
                </form>

                <a href="<?php echo htmlspecialchars($ANA_SAYFA_URL, ENT_QUOTES, 'UTF-8'); ?>" class="geri-link">
                    &larr; Ana Sayfaya Dön
                </a>
            </div>
        </div>
    </main>

</body>
</html>
