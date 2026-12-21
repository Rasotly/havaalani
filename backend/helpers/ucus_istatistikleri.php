<?php

// Admin paneli özet kartları için toplam, giden, gelen ve gecikmeli/iptal sayılarını hesaplar
function ucusIstatistikleriHesapla($ucuslar) {
    $sonuc = [
        'toplam' => count($ucuslar),
        'giden' => 0,
        'gelen' => 0,
        'gecikmeli_iptal' => 0
    ];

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
