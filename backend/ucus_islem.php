<?php
// =====================================================================
// UÇUŞ VERİ İŞLEMLERİ MODÜLÜ (backend/ucus_islem.php)
// JSON dosyasından uçuş okuma, yazma, ID ile tek uçuş bulma ve
// tüm uçuş bilgilerini (tür, uçuş no, havayolu, şehir, saat, durum)
// güncelleme fonksiyonlarını içerir.
// Not: İleride veritabanı bağlandığında bu fonksiyonlar SQL SELECT,
// INSERT, UPDATE ve DELETE sorgularıyla değiştirilebilir.
// =====================================================================

// Sistemde seçilebilecek havayolu şirketleri (ekle/düzenle formlarında ortak kullanılır)
$GECERLI_HAVAYOLLARI = [
    'Turkish Airlines',
    'Pegasus',
    'AJet',
    'SunExpress'
];

/**
 * data/flights.json dosyasını okuyup PHP dizisi olarak döndürür.
 */
function ucuslariOku($dosyaYolu) {
    if (!file_exists($dosyaYolu)) {
        return [];
    }

    $icerik = file_get_contents($dosyaYolu);
    $veriler = json_decode($icerik, true);

    return is_array($veriler) ? $veriler : [];
}

/**
 * Güncel uçuş listesini düzenli JSON formatında dosyaya kaydeder.
 */
function ucuslariKaydet($dosyaYolu, $ucuslar) {
    $klasor = dirname($dosyaYolu);
    if (!is_dir($klasor)) {
        mkdir($klasor, 0777, true);
    }

    $jsonMetni = json_encode(array_values($ucuslar), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($dosyaYolu, $jsonMetni) !== false;
}

/**
 * Verilen ID değerine sahip tek bir uçuşu bulup döndürür (bulunamazsa null).
 */
function ucusBul($ucuslar, $hedefId) {
    foreach ($ucuslar as $ucus) {
        if (($ucus['id'] ?? '') === $hedefId) {
            return $ucus;
        }
    }

    return null;
}

/**
 * Verilen ID'ye sahip uçuşun tüm alanlarını günceller.
 * Başarılıysa true, kayıt bulunamazsa false döndürür.
 */
function ucusBilgileriniGuncelle(&$ucuslar, $hedefId, $yeniVeri) {
    foreach ($ucuslar as &$ucus) {
        if (($ucus['id'] ?? '') === $hedefId) {
            $ucus['type'] = $yeniVeri['type'];
            $ucus['flightNo'] = $yeniVeri['flightNo'];
            $ucus['airline'] = $yeniVeri['airline'];
            $ucus['city'] = $yeniVeri['city'];
            $ucus['time'] = $yeniVeri['time'];
            $ucus['status'] = $yeniVeri['status'];
            return true;
        }
    }
    unset($ucus);

    return false;
}
