<?php

// Türkçe karakter uyumlu arama için metni küçük harfe normalize eder
function aramayaUygunHaleGetir($metin) {
    $temiz = str_replace(['İ', 'I', 'ı'], ['i', 'i', 'i'], trim($metin));

    if (function_exists('mb_strtolower')) {
        return mb_strtolower($temiz, 'UTF-8');
    }

    return strtolower($temiz);
}

// Uçuş listesini tür, durum ve arama metnine göre sunucu tarafında filtreler
function ucuslariFiltrele($ucuslar, $tur = '', $durum = '', $arama = '') {
    $sonuc = [];
    $aranan = aramayaUygunHaleGetir($arama);

    foreach ($ucuslar as $ucus) {
        $ucus_turu = $ucus['type'] ?? 'giden';
        $ucus_durumu = $ucus['status'] ?? '';

        if ($tur !== '' && $ucus_turu !== $tur) {
            continue;
        }

        if ($durum !== '' && $ucus_durumu !== $durum) {
            continue;
        }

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
