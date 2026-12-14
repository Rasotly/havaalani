<?php
// =====================================================================
// ERCAN HAVALİMANI (ECN) - UÇUŞ DÜZENLEME SAYFASI (backend/admin/duzenle.php)
// Seçilen uçuşun tüm bilgilerini (Tür, Uçuş No, Havayolu, Şehir, Saat,
// Durum) güncellemek için kullanılır.
// =====================================================================

// 1. OTURUM KONTROLÜ VE ÖNBELLEK ENGELLEME
session_start();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Uçuş okuma, bulma ve güncelleme yardımcı modülünü dahil et
require_once __DIR__ . '/../helpers/ucus_islem.php';

$VERI_DOSYASI = __DIR__ . '/../data/flights.json';
$GECERLI_DURUMLAR = ['Zamanında', 'Gecikmeli', 'İptal', 'Kapı Kapandı'];
$GECERLI_TURLER = ['giden', 'gelen'];

// Düzenlenecek uçuşun ID'sini GET veya POST üzerinden al ve veritabanından bul
$hedef_id = $_POST['id'] ?? ($_GET['id'] ?? '');
$ucus = ucusBul($VERI_DOSYASI, $hedef_id);

// Geçersiz ID gelirse kullanıcıyı uyarı ile admin paneline geri gönder
if ($ucus === null) {
    $_SESSION['hata_mesaji'] = 'Düzenlenmek istenen uçuş bulunamadı.';
    header('Location: panel.php');
    exit;
}

$hata_mesaji = '';

// 2. FORM GÖNDERİLDİĞİNDE TÜM UÇUŞ BİLGİLERİNİ GÜNCELLE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tur = $_POST['type'] ?? 'giden';
    $ucus_no = strtoupper(trim($_POST['flightNo'] ?? ''));
    $havayolu = trim($_POST['airline'] ?? '');
    $sehir = trim($_POST['city'] ?? '');
    $saat = trim($_POST['time'] ?? '');
    $durum = $_POST['status'] ?? 'Zamanında';

    if (!in_array($tur, $GECERLI_TURLER, true)) {
        $tur = 'giden';
    }
    if (!in_array($havayolu, $GECERLI_HAVAYOLLARI, true)) {
        $havayolu = '';
    }
    if (!in_array($durum, $GECERLI_DURUMLAR, true)) {
        $durum = 'Zamanında';
    }

    if ($ucus_no === '' || $havayolu === '' || $sehir === '' || $saat === '') {
        $hata_mesaji = 'Lütfen tüm alanları eksiksiz doldurun.';
        // Kullanıcının girdiği değerleri formda koru
        $ucus = [
            'id' => $hedef_id,
            'type' => $tur,
            'flightNo' => $ucus_no,
            'airline' => $havayolu,
            'city' => $sehir,
            'time' => $saat,
            'status' => $durum
        ];
    } else {
        $yeni_veri = [
            'type' => $tur,
            'flightNo' => $ucus_no,
            'airline' => $havayolu,
            'city' => $sehir,
            'time' => $saat,
            'status' => $durum
        ];

        if (ucusBilgileriniGuncelle($VERI_DOSYASI, $hedef_id, $yeni_veri)) {
            $_SESSION['basari_mesaji'] = $ucus_no . ' uçuşunun bilgileri başarıyla güncellendi.';
            header('Location: panel.php');
            exit;
        } else {
            $hata_mesaji = 'Uçuş bilgileri kaydedilirken bir hata oluştu.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Uçuş Düzenle - Ercan Havalimanı (ECN)</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/frontend/public/favicon-32x32.png?v=3">
    <link rel="icon" href="/frontend/public/favicon.ico?v=3">
    <link rel="stylesheet" href="admin_style.css">
</head>
<body>

    <!-- Üst Yönetim Çubuğu -->
    <header class="admin-ust-bar">
        <div class="konteyner admin-bar-icerik">
            <div class="admin-baslik-grubu">
                <span class="admin-logo-kutu" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/>
                    </svg>
                </span>
                <span class="admin-baslik">Ercan Havalimanı (ECN) - Uçuş Düzenle</span>
            </div>

            <div class="admin-bar-butonlar">
                <a href="panel.php" class="buton buton-beyaz-cerceve">
                    &larr; Panele Dön
                </a>
                <a href="logout.php" class="buton buton-turuncu">
                    Çıkış Yap
                </a>
            </div>
        </div>
        <div class="kurumsal-serit" aria-hidden="true"></div>
    </header>

    <main class="admin-icerik">
        <div class="konteyner">

            <?php if ($hata_mesaji !== ''): ?>
                <div class="bildirim bildirim-hata" role="alert">
                    <?php echo htmlspecialchars($hata_mesaji, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <!-- Uçuş Bilgilerini Düzenleme Kartı -->
            <section class="panel-karti">
                <h2 class="kart-baslik">
                    Uçuş Bilgilerini Düzenle: <?php echo htmlspecialchars($ucus['flightNo'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                </h2>
                <p class="kart-alt-yazi">Uçuş numarası, havayolu, şehir, saat, tür veya durum bilgilerini aşağıdan güncelleyebilirsiniz.</p>

                <form method="POST" action="duzenle.php">
                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($hedef_id, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="form-izgara">
                        <div class="form-grup">
                            <label for="type">Uçuş Türü</label>
                            <select id="type" name="type" class="form-kontrol" required>
                                <option value="giden" <?php echo ($ucus['type'] ?? 'giden') === 'giden' ? 'selected' : ''; ?>>Giden Yolcu</option>
                                <option value="gelen" <?php echo ($ucus['type'] ?? 'giden') === 'gelen' ? 'selected' : ''; ?>>Gelen Yolcu</option>
                            </select>
                        </div>

                        <div class="form-grup">
                            <label for="flightNo">Uçuş No</label>
                            <input
                                type="text"
                                id="flightNo"
                                name="flightNo"
                                class="form-kontrol"
                                value="<?php echo htmlspecialchars($ucus['flightNo'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                required
                            >
                        </div>

                        <div class="form-grup">
                            <label for="airline">Havayolu</label>
                            <select id="airline" name="airline" class="form-kontrol" required>
                                <option value="">Havayolu Seçin</option>
                                <?php foreach ($GECERLI_HAVAYOLLARI as $havayolu_secenek): ?>
                                    <option
                                        value="<?php echo htmlspecialchars($havayolu_secenek, ENT_QUOTES, 'UTF-8'); ?>"
                                        <?php echo ($ucus['airline'] ?? '') === $havayolu_secenek ? 'selected' : ''; ?>
                                    >
                                        <?php echo htmlspecialchars($havayolu_secenek, ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-grup">
                            <label for="city">Şehir / Rota</label>
                            <input
                                type="text"
                                id="city"
                                name="city"
                                class="form-kontrol"
                                value="<?php echo htmlspecialchars($ucus['city'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                required
                            >
                        </div>

                        <div class="form-grup">
                            <label for="time">Saat</label>
                            <input
                                type="time"
                                id="time"
                                name="time"
                                class="form-kontrol"
                                value="<?php echo htmlspecialchars($ucus['time'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                required
                            >
                        </div>

                        <div class="form-grup">
                            <label for="status">Durum</label>
                            <select id="status" name="status" class="form-kontrol" required>
                                <?php foreach ($GECERLI_DURUMLAR as $durum_secenek): ?>
                                    <option
                                        value="<?php echo htmlspecialchars($durum_secenek, ENT_QUOTES, 'UTF-8'); ?>"
                                        <?php echo ($ucus['status'] ?? '') === $durum_secenek ? 'selected' : ''; ?>
                                    >
                                        <?php echo htmlspecialchars($durum_secenek, ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-alt-buton" style="gap: 10px;">
                        <a href="panel.php" class="buton buton-ikincil">
                            İptal
                        </a>
                        <button type="submit" class="buton buton-turuncu">
                            Değişiklikleri Kaydet
                        </button>
                    </div>
                </form>
            </section>

        </div>
    </main>

</body>
</html>
