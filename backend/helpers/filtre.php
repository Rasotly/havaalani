<?php
// =====================================================================
// UÇUŞ FİLTRELEME VE ARAMA MODÜLÜ (backend/helpers/filtre.php)
// Admin panelindeki $_GET parametrelerine göre sunucu tarafında
// tür, durum ve metin araması yapar.
// Not: İleride veritabanı bağlandığında bu fonksiyon SQL WHERE ve
// LIKE sorgularıyla kolayca değiştirilebilir.
// =====================================================================

/**
 * Türkçe karakter uyumlu büyük/küçük harf duyarsız arama için metni normalize eder.
 *
 * @param string $metin Normalize edilecek metin
 * @return string Küçük harfe çevrilmiş metin
 */
function aramayaUygunHaleGetir($metin) {
    $temiz = str_replace(['İ', 'I', 'ı'], ['i', 'i', 'i'], trim($metin));

    if (function_exists('mb_strtolower')) {
        return mb_strtolower($temiz, 'UTF-8');
    }

    return strtolower($temiz);
}

/**
 * Verilen uçuş listesini tür, durum ve arama metnine göre filtreler.
 *
 * @param array  $ucuslar Tüm uçuşların listesi
 * @param string $tur     Seçilen tür ('giden', 'gelen' veya boş)
 * @param string $durum   Seçilen durum ('Zamanında', 'Gecikmeli' vb. veya boş)
 * @param string $arama   Arama kutusuna yazılan metin (uçuş no, havayolu veya şehir)
 * @return array Filtrelenmiş uçuş dizisi
 */
function ucuslariFiltrele($ucuslar, $tur = '', $durum = '', $arama = '') {
    $sonuc = [];
    $aranan = aramayaUygunHaleGetir($arama);

    foreach ($ucuslar as $ucus) {
        $ucus_turu = $ucus['type'] ?? 'giden';
        $ucus_durumu = $ucus['status'] ?? '';

        // 1. Tür filtresi (Giden / Gelen)
        if ($tur !== '' && $ucus_turu !== $tur) {
            continue;
        }

        // 2. Durum filtresi (Zamanında, Gecikmeli, İptal, Kapı Kapandı)
        if ($durum !== '' && $ucus_durumu !== $durum) {
            continue;
        }

        // 3. Metin araması (Uçuş No, Havayolu veya Şehir / Rota)
        if ($aranan !== '') {
            $ucus_no = aramayaUygunHaleGetir($ucus['flightNo'] ?? '');
            $havayolu = aramayaUygunHaleGetir($ucus['airline'] ?? '');
            $sehir = aramayaUygunHaleGetir($ucus['city'] ?? '');

            $eslesme_var = (
                strpos($ucus_no, $aranan) !== false ||
                strpos($havayolu, $aranan) !== false ||
                strpos($sehir, $aranan) !== false
            );

            if (!$eslesme_var) {
                continue;
            }
        }

        $sonuc[] = $ucus;
    }

    return $sonuc;
}
