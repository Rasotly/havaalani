<?php
// =====================================================================
// UÇUŞ İSTATİSTİK HESAPLAMA MODÜLÜ (backend/helpers/istatistik.php)
// Admin panelindeki özet istatistik kartları için sunucu tarafında
// toplam, giden, gelen ve gecikmeli/iptal uçuş sayılarını hesaplar.
// Not: İleride veritabanı bağlandığında bu fonksiyon SQL COUNT()
// sorgularıyla kolayca değiştirilebilir.
// =====================================================================

/**
 * Verilen uçuş listesini dolaşarak temel istatistik sayılarını döndürür.
 *
 * @param array $ucuslar data/flights.json dosyasından okunan uçuş dizisi
 * @return array Hesaplanan istatistik değerleri
 */
function ucusIstatistikleriHesapla($ucuslar) {
    $sonuc = [
        'toplam' => count($ucuslar),
        'giden' => 0,
        'gelen' => 0,
        'gecikmeli_iptal' => 0
    ];

    // Her uçuşu tek tek kontrol ederek ilgili sayaçları artır
    foreach ($ucuslar as $ucus) {
        $tur = $ucus['type'] ?? 'giden';
        $durum = $ucus['status'] ?? '';

        if ($tur === 'gelen') {
            $sonuc['gelen']++;
        } else {
            $sonuc['giden']++;
        }

        if ($durum === 'Gecikmeli' || $durum === 'İptal') {
            $sonuc['gecikmeli_iptal']++;
        }
    }

    return $sonuc;
}
