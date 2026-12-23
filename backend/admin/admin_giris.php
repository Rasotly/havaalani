<?php

session_start();

require_once __DIR__ . '/../helpers/csrf_koruma.php';

$ADMIN_KULLANICI_ADI = 'admin';
$ADMIN_SIFRE = 'admin';

$ANA_SAYFA_URL = 'http://localhost:4141';

if (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: admin_panel.php');
    exit;
}

$hata_mesaji = '';
$girilen_kullanici = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $girilen_kullanici = trim($_POST['kullanici_adi'] ?? '');
    $girilen_sifre = $_POST['sifre'] ?? '';

    if (!csrfDogrula($_POST['csrf_token'] ?? '')) {
        $hata_mesaji = 'Güvenlik doğrulaması (CSRF) başarısız. Lütfen sayfayı yenileyip tekrar deneyin.';
    } elseif ($girilen_kullanici === $ADMIN_KULLANICI_ADI && $girilen_sifre === $ADMIN_SIFRE) {

        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $ADMIN_KULLANICI_ADI;

        header('Location: admin_panel.php');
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
    <link rel="stylesheet" href="admin.css">
</head>
<body>

    <main class="giris-sayfasi">
        <div class="giris-karti">

            <div class="kurumsal-serit" aria-hidden="true"></div>

            <div class="giris-kart-icerik">

                <div class="giris-logo-alani">
                    <img src="/frontend/public/logo.png" alt="Ercan Havalimanı Logosu" class="giris-logo-resim">
                    <h1>Admin Girişi</h1>
                    <p>Ercan Havalimanı (ECN) Uçuş Yönetim Paneli</p>
                </div>

                <?php if ($hata_mesaji !== ''): ?>
                    <div class="bildirim bildirim-hata" role="alert">
                        <?php echo htmlspecialchars($hata_mesaji, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="admin_giris.php">
                    <?php echo csrfAlaniOlustur(); ?>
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
