<?php
// =====================================================================
// UÇUŞ VERİLERİ JSON API'Sİ (api/flights.php)
// Ana sayfanın fetch() ile tüm güncel uçuşları çekmesi için kullanılır.
// =====================================================================

// Yanıtın UTF-8 JSON formatında olduğunu ve farklı porttan erişilebileceğini belirt
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store, no-cache, must-revalidate');

// Uçuş verilerinin saklandığı JSON dosyasının yolu
$veri_dosyasi = __DIR__ . '/../data/flights.json';

// Dosya mevcutsa içeriğini oku ve diziye çevir; yoksa boş liste döndür
$ucuslar = [];
if (file_exists($veri_dosyasi)) {
    $json_icerik = file_get_contents($veri_dosyasi);
    $cozulmus_veri = json_decode($json_icerik, true);

    if (is_array($cozulmus_veri)) {
        $ucuslar = $cozulmus_veri;
    }
}

// Türkçe karakterleri bozmadan JSON çıktısını ekrana yaz
echo json_encode($ucuslar, JSON_UNESCAPED_UNICODE);
