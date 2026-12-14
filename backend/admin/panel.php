<?php
// =====================================================================
// ERCAN HAVALİMANI (ECN) - ADMİN UÇUŞ YÖNETİM PANELİ (backend/admin/panel.php)
// =====================================================================

// 1. OTURUM KONTROLÜ VE ÖNBELLEK ENGELLEME
session_start();

// Çıkış yapıldıktan sonra tarayıcı geri tuşuyla panelin önbellekten açılmasını engelle
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Giriş yapmamış kullanıcıyı otomatik olarak login.php sayfasına yönlendir
if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Temel ayarlar
$VERI_DOSYASI = __DIR__ . '/../data/flights.json';
$ANA_SAYFA_URL = 'http://localhost:4141'; // Ana sayfa (Vite) adresi
$GECERLI_DURUMLAR = ['Zamanında', 'Gecikmeli', 'İptal', 'Kapı Kapandı'];
$GECERLI_TURLER = ['giden', 'gelen'];

// =====================================================================
// 2. MODÜLLERİ DAHİL ET VE VERİLERİ OKU (backend/helpers/)
// =====================================================================
require_once __DIR__ . '/../helpers/ucus_islem.php';
require_once __DIR__ . '/../helpers/istatistik.php';
require_once __DIR__ . '/../helpers/filtre.php';
require_once __DIR__ . '/../helpers/kullanici_islem.php';

// Durum metnine göre uygun CSS rozet sınıfını döndürür
function durumRozetSinifi($durum) {
    if ($durum === 'Zamanında') return 'rozet-zamaninda';
    if ($durum === 'Gecikmeli') return 'rozet-gecikmeli';
    if ($durum === 'İptal') return 'rozet-iptal';
    return 'rozet-kapandi';
}

// Mevcut uçuşları dosyadan oku
$ucuslar = ucuslariOku($VERI_DOSYASI);

// =====================================================================
// 3. FORM İŞLEMLERİ (EKLEME, DURUM GÜNCELLEME VE SİLME)
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = $_POST['islem'] ?? '';

    // --- A) YENİ UÇUŞ EKLEME ---
    if ($islem === 'ekle') {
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
            $_SESSION['hata_mesaji'] = 'Lütfen tüm uçuş bilgilerini eksiksiz doldurun.';
        } else {
            $yeni_ucus = [
                'type' => $tur,
                'flightNo' => $ucus_no,
                'airline' => $havayolu,
                'city' => $sehir,
                'time' => $saat,
                'status' => $durum
            ];

            if (ucusEkle($VERI_DOSYASI, $yeni_ucus)) {
                $_SESSION['basari_mesaji'] = 'Yeni uçuş başarıyla eklendi.';
            } else {
                $_SESSION['hata_mesaji'] = 'Uçuş kaydedilirken bir hata oluştu.';
            }
        }

        header('Location: panel.php');
        exit;
    }

    // --- B) MEVCUT UÇUŞU SİLME ---
    if ($islem === 'sil') {
        $hedef_id = $_POST['id'] ?? '';

        if ($hedef_id !== '') {
            if (ucusSil($VERI_DOSYASI, $hedef_id)) {
                $_SESSION['basari_mesaji'] = 'Uçuş başarıyla silindi.';
            } else {
                $_SESSION['hata_mesaji'] = 'Uçuş silinemedi.';
            }
        }

        header('Location: panel.php');
        exit;
    }

    // --- C) KAYITLI KULLANICIYI SİLME ---
    if ($islem === 'kullanici_sil') {
        $hedef_kullanici_id = $_POST['user_id'] ?? '';

        if ($hedef_kullanici_id !== '' && kullaniciSil($hedef_kullanici_id)) {
            $_SESSION['basari_mesaji'] = 'Kullanıcı hesabı başarıyla silindi.';
        } else {
            $_SESSION['hata_mesaji'] = 'Kullanıcı hesabı silinemedi.';
        }

        header('Location: panel.php?sekme=yolcular');
        exit;
    }
}

// Tek seferlik bildirim mesajlarını oturumdan al ve temizle
$basari_mesaji = $_SESSION['basari_mesaji'] ?? '';
$hata_mesaji = $_SESSION['hata_mesaji'] ?? '';
unset($_SESSION['basari_mesaji'], $_SESSION['hata_mesaji']);

// Özet kartları için uçuş istatistiklerini ve kayıtlı yolcuları PHP tarafında oku
$istatistikler = ucusIstatistikleriHesapla($ucuslar);
$kullanicilar = kullanicilariOku();

// Aktif admin paneli sekmesi ("ucuslar" veya "yolcular")
$aktif_sekme = ($_GET['sekme'] ?? 'ucuslar') === 'yolcular' ? 'yolcular' : 'ucuslar';

// URL'den gelen $_GET parametreleriyle sunucu tarafında uçuşları filtrele
$secili_tur = $_GET['tur'] ?? '';
$secili_durum = $_GET['durum'] ?? '';
$arama_metni = trim($_GET['ara'] ?? '');

if (!in_array($secili_tur, $GECERLI_TURLER, true)) {
    $secili_tur = '';
}
if (!in_array($secili_durum, $GECERLI_DURUMLAR, true)) {
    $secili_durum = '';
}

$filtre_aktif_mi = ($secili_tur !== '' || $secili_durum !== '' || $arama_metni !== '');
$filtrelenmis_ucuslar = ucuslariFiltrele($ucuslar, $secili_tur, $secili_durum, $arama_metni);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Paneli - Ercan Havalimanı (ECN)</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/frontend/public/favicon-32x32.png?v=3">
    <link rel="icon" href="/frontend/public/favicon.ico?v=3">
    <link rel="stylesheet" href="admin_style.css">
</head>
<body>

    <!-- =========================================================
         1. ÜST YÖNETİM ÇUBUĞU
         ========================================================= -->
    <header class="admin-ust-bar">
        <div class="konteyner admin-bar-icerik">
            <div class="admin-baslik-grubu">
                <span class="admin-logo-kutu">
                    <img src="/frontend/public/logo.png" alt="Ercan Havalimanı Logosu" class="admin-logo-resim">
                </span>
                <span class="admin-baslik">Ercan Havalimanı (ECN) - Admin Paneli</span>
            </div>

            <div class="admin-bar-butonlar">
                <a href="<?php echo htmlspecialchars($ANA_SAYFA_URL, ENT_QUOTES, 'UTF-8'); ?>" class="buton buton-beyaz-cerceve">
                    Siteyi Görüntüle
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

            <!-- İşlem Sonucu Bildirim Mesajları -->
            <?php if ($basari_mesaji !== ''): ?>
                <div class="bildirim bildirim-basari" role="status">
                    <?php echo htmlspecialchars($basari_mesaji, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <?php if ($hata_mesaji !== ''): ?>
                <div class="bildirim bildirim-hata" role="alert">
                    <?php echo htmlspecialchars($hata_mesaji, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <!-- =========================================================
                 1.5 ÖZET İSTATİSTİK KARTLARI (backend/istatistik.php)
                 ========================================================= -->
            <section class="istatistik-izgara" aria-label="Uçuş Özet İstatistikleri">
                <div class="istatistik-karti kart-lacivert">
                    <span class="istatistik-etiket">Toplam Uçuş</span>
                    <strong class="istatistik-sayi"><?php echo (int) $istatistikler['toplam']; ?></strong>
                    <span class="istatistik-aciklama">Sistemdeki tüm kayıtlı uçuşlar</span>
                </div>

                <div class="istatistik-karti kart-mavi">
                    <span class="istatistik-etiket">Giden Yolcu</span>
                    <strong class="istatistik-sayi"><?php echo (int) $istatistikler['giden']; ?></strong>
                    <span class="istatistik-aciklama">Ercan'dan kalkacak uçuşlar</span>
                </div>

                <div class="istatistik-karti kart-turuncu">
                    <span class="istatistik-etiket">Gelen Yolcu</span>
                    <strong class="istatistik-sayi"><?php echo (int) $istatistikler['gelen']; ?></strong>
                    <span class="istatistik-aciklama">Ercan'a inecek uçuşlar</span>
                </div>

                <div class="istatistik-karti kart-kirmizi">
                    <span class="istatistik-etiket">Gecikmeli / İptal</span>
                    <strong class="istatistik-sayi"><?php echo (int) $istatistikler['gecikmeli_iptal']; ?></strong>
                    <span class="istatistik-aciklama">Dikkat gerektiren uçuşlar</span>
                </div>

                <div class="istatistik-karti kart-yesil">
                    <span class="istatistik-etiket">Kayıtlı Yolcu</span>
                    <strong class="istatistik-sayi"><?php echo count($kullanicilar); ?></strong>
                    <span class="istatistik-aciklama">Üye olan yolcu hesapları</span>
                </div>
            </section>

            <!-- =========================================================
                 1.7 PANEL SEKMELERİ (UÇUŞ YÖNETİMİ / KAYITLI YOLCULAR)
                 ========================================================= -->
            <nav class="panel-sekme-bar" aria-label="Admin Paneli Bölümleri">
                <a
                    href="panel.php?sekme=ucuslar"
                    class="panel-sekme-buton <?php echo $aktif_sekme === 'ucuslar' ? 'aktif' : ''; ?>"
                >
                    Uçuş Ekle &amp; Yönet (<?php echo count($ucuslar); ?>)
                </a>
                <a
                    href="panel.php?sekme=yolcular"
                    class="panel-sekme-buton <?php echo $aktif_sekme === 'yolcular' ? 'aktif' : ''; ?>"
                >
                    Kayıtlı Yolcular (<?php echo count($kullanicilar); ?>)
                </a>
            </nav>

            <?php if ($aktif_sekme === 'ucuslar'): ?>
            <!-- =========================================================
                 2. YENİ UÇUŞ EKLEME FORMU
                 ========================================================= -->
            <section class="panel-karti">
                <h2 class="kart-baslik">Yeni Uçuş Ekle</h2>
                <p class="kart-alt-yazi">Eklediğiniz uçuşlar anında ana sayfadaki uçuş bilgi panosuna yansır.</p>

                <form method="POST" action="panel.php">
                    <input type="hidden" name="islem" value="ekle">

                    <div class="form-izgara">
                        <div class="form-grup">
                            <label for="type">Uçuş Türü</label>
                            <select id="type" name="type" class="form-kontrol" required>
                                <option value="giden">Giden Yolcu</option>
                                <option value="gelen">Gelen Yolcu</option>
                            </select>
                        </div>

                        <div class="form-grup">
                            <label for="flightNo">Uçuş No</label>
                            <input
                                type="text"
                                id="flightNo"
                                name="flightNo"
                                class="form-kontrol"
                                placeholder="Örn. TK965"
                                required
                            >
                        </div>

                        <div class="form-grup">
                            <label for="airline">Havayolu</label>
                            <select id="airline" name="airline" class="form-kontrol" required>
                                <option value="">Havayolu Seçin</option>
                                <?php foreach ($GECERLI_HAVAYOLLARI as $havayolu_secenek): ?>
                                    <option value="<?php echo htmlspecialchars($havayolu_secenek, ENT_QUOTES, 'UTF-8'); ?>">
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
                                placeholder="Örn. Antalya (AYT)"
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
                                value="21:30"
                                required
                            >
                        </div>

                        <div class="form-grup">
                            <label for="status">Durum</label>
                            <select id="status" name="status" class="form-kontrol" required>
                                <?php foreach ($GECERLI_DURUMLAR as $durum_secenek): ?>
                                    <option value="<?php echo htmlspecialchars($durum_secenek, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo htmlspecialchars($durum_secenek, ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-alt-buton">
                        <button type="submit" class="buton buton-turuncu">
                            Uçuş Ekle
                        </button>
                    </div>
                </form>
            </section>

            <!-- =========================================================
                 3. MEVCUT UÇUŞLARI FİLTRELEME, LİSTELEME, GÜNCELLEME VE SİLME
                 ========================================================= -->
            <section class="panel-karti">
                <h2 class="kart-baslik">
                    Mevcut Uçuşlar (<?php echo $filtre_aktif_mi ? count($filtrelenmis_ucuslar) . ' / ' . count($ucuslar) : count($ucuslar); ?>)
                </h2>
                <p class="kart-alt-yazi">Sistemde kayıtlı uçuşları tür, durum veya anahtar kelimeye göre filtreleyip yönetebilirsiniz.</p>

                <!-- Sunucu Tarafı Filtreleme Formu (method="GET" -> backend/helpers/filtre.php) -->
                <form method="GET" action="panel.php" class="filtre-formu">
                    <input type="hidden" name="sekme" value="ucuslar">
                    <div class="form-grup">
                        <label for="filtre-tur">Uçuş Türü</label>
                        <select id="filtre-tur" name="tur" class="form-kontrol">
                            <option value="">Tümü</option>
                            <option value="giden" <?php echo $secili_tur === 'giden' ? 'selected' : ''; ?>>Giden Yolcu</option>
                            <option value="gelen" <?php echo $secili_tur === 'gelen' ? 'selected' : ''; ?>>Gelen Yolcu</option>
                        </select>
                    </div>

                    <div class="form-grup">
                        <label for="filtre-durum">Durum</label>
                        <select id="filtre-durum" name="durum" class="form-kontrol">
                            <option value="">Tümü</option>
                            <?php foreach ($GECERLI_DURUMLAR as $durum_secenek): ?>
                                <option
                                    value="<?php echo htmlspecialchars($durum_secenek, ENT_QUOTES, 'UTF-8'); ?>"
                                    <?php echo $secili_durum === $durum_secenek ? 'selected' : ''; ?>
                                >
                                    <?php echo htmlspecialchars($durum_secenek, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-grup">
                        <label for="filtre-ara">Arama</label>
                        <input
                            type="text"
                            id="filtre-ara"
                            name="ara"
                            class="form-kontrol"
                            value="<?php echo htmlspecialchars($arama_metni, ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="Uçuş no, havayolu veya şehir..."
                        >
                    </div>

                    <div class="filtre-butonlar">
                        <button type="submit" class="buton buton-lacivert">
                            Filtrele
                        </button>
                        <?php if ($filtre_aktif_mi): ?>
                            <a href="panel.php?sekme=ucuslar" class="buton buton-ikincil">
                                Temizle
                            </a>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="tablo-sarici">
                    <table class="admin-tablo">
                        <thead>
                            <tr>
                                <th>Tür</th>
                                <th>Uçuş No</th>
                                <th>Havayolu</th>
                                <th>Şehir / Rota</th>
                                <th>Saat</th>
                                <th>Durum</th>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($filtrelenmis_ucuslar) === 0): ?>
                                <tr>
                                    <td colspan="7" class="bos-tablo">
                                        <?php echo $filtre_aktif_mi ? 'Seçilen filtrelere uygun uçuş bulunamadı.' : 'Sistemde henüz kayıtlı uçuş bulunmuyor.'; ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($filtrelenmis_ucuslar as $ucus): ?>
                                    <?php
                                        $ucus_id = $ucus['id'] ?? '';
                                        $ucus_tur = ($ucus['type'] ?? 'giden') === 'gelen' ? 'gelen' : 'giden';
                                        $ucus_durum = $ucus['status'] ?? 'Zamanında';
                                    ?>
                                    <tr>
                                        <td>
                                            <span class="rozet <?php echo $ucus_tur === 'giden' ? 'rozet-giden' : 'rozet-gelen'; ?>">
                                                <?php echo $ucus_tur === 'giden' ? 'Giden' : 'Gelen'; ?>
                                            </span>
                                        </td>
                                        <td class="ucus-no">
                                            <?php echo htmlspecialchars($ucus['flightNo'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($ucus['airline'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($ucus['city'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($ucus['time'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                        </td>
                                        <td>
                                            <span class="rozet <?php echo durumRozetSinifi($ucus_durum); ?>">
                                                <?php echo htmlspecialchars($ucus_durum, ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="islem-grubu">
                                                <!-- Tüm Bilgileri (Uçuş No, Havayolu, Şehir, Saat, Tür, Durum) Düzenleme Linki -->
                                                <a
                                                    href="duzenle.php?id=<?php echo urlencode($ucus_id); ?>"
                                                    class="buton buton-lacivert buton-kucuk"
                                                >
                                                    Düzenle
                                                </a>

                                                <!-- Uçuş Silme Formu -->
                                                <form
                                                    method="POST"
                                                    action="panel.php"
                                                    class="satir-form"
                                                    onsubmit="return confirm('Bu uçuşu silmek istediğinize emin misiniz?');"
                                                >
                                                    <input type="hidden" name="islem" value="sil">
                                                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($ucus_id, ENT_QUOTES, 'UTF-8'); ?>">
                                                    <button type="submit" class="buton buton-kirmizi buton-kucuk">
                                                        Sil
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <?php else: ?>

            <!-- =========================================================
                 4. KAYITLI YOLCULAR / KULLANICILAR (PostgreSQL users tablosu)
                 ========================================================= -->
            <section class="panel-karti" id="kayitli-kullanicilar">
                <h2 class="kart-baslik">Kayıtlı Yolcular (<?php echo count($kullanicilar); ?>)</h2>
                <p class="kart-alt-yazi">Ana sayfadaki Kayıt Ol formundan üye olan kullanıcılar PostgreSQL veritabanından canlı olarak listelenir.</p>

                <div class="tablo-sarici">
                    <table class="admin-tablo">
                        <thead>
                            <tr>
                                <th>#ID</th>
                                <th>Ad Soyad</th>
                                <th>E-posta</th>
                                <th>Telefon</th>
                                <th>Şehir</th>
                                <th>Kayıt Tarihi</th>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($kullanicilar) === 0): ?>
                                <tr>
                                    <td colspan="7" class="bos-tablo">Veritabanında henüz kayıtlı yolcu bulunmuyor.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($kullanicilar as $kullanici): ?>
                                    <?php
                                        $kayit_tarihi = '-';
                                        if (!empty($kullanici['created_at'])) {
                                            $zaman = strtotime($kullanici['created_at']);
                                            if ($zaman !== false) {
                                                $kayit_tarihi = date('d.m.Y H:i', $zaman);
                                            }
                                        }
                                        $telefon = trim($kullanici['phone'] ?? '');
                                        $sehir = trim($kullanici['city'] ?? '');
                                    ?>
                                    <tr>
                                        <td class="ucus-no">#<?php echo (int) ($kullanici['id'] ?? 0); ?></td>
                                        <td><?php echo htmlspecialchars($kullanici['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($kullanici['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($telefon !== '' ? $telefon : '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($sehir !== '' ? $sehir : '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($kayit_tarihi, ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <form
                                                method="POST"
                                                action="panel.php"
                                                class="satir-form"
                                                onsubmit="return confirm('Bu kullanıcı hesabını silmek istediğinize emin misiniz?');"
                                            >
                                                <input type="hidden" name="islem" value="kullanici_sil">
                                                <input type="hidden" name="user_id" value="<?php echo (int) ($kullanici['id'] ?? 0); ?>">
                                                <button type="submit" class="buton buton-kirmizi buton-kucuk">
                                                    Sil
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <?php endif; ?>

        </div>
    </main>

</body>
</html>
