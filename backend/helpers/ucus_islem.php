<?php
// =====================================================================
// UÇUŞ VERİ İŞLEMLERİ MODÜLÜ (backend/helpers/ucus_islem.php)
// Uçuş okuma, ekleme, tek kayıt bulma, güncelleme ve silme işlemlerini
// PostgreSQL (PDO Prepared Statements) üzerinden yürütür.
// Veritabanı kapalıysa yedek olarak backend/data/flights.json kullanılır.
// =====================================================================

require_once __DIR__ . '/db.php';

// Sistemde seçilebilecek havayolu şirketleri (ekle/düzenle formlarında ortak kullanılır)
$GECERLI_HAVAYOLLARI = [
    'Turkish Airlines',
    'Pegasus',
    'AJet',
    'SunExpress'
];

/**
 * Tüm uçuşları PostgreSQL veritabanından (bağlantı yoksa JSON yedeğinden) okur.
 */
function ucuslariOku($yedekDosyaYolu) {
    $pdo = dbBaglan();

    if ($pdo !== null) {
        $sorgu = $pdo->query(
            'SELECT id, type, flight_no AS "flightNo", airline, city, time, status
             FROM flights
             ORDER BY id ASC'
        );
        return $sorgu->fetchAll();
    }

    // Yedek (fallback): Veritabanı kapalıysa JSON dosyasından oku
    if (!file_exists($yedekDosyaYolu)) {
        return [];
    }

    $icerik = file_get_contents($yedekDosyaYolu);
    $veriler = json_decode($icerik, true);
    return is_array($veriler) ? $veriler : [];
}

/**
 * Yedek JSON dosyasına yazma yardımcısı (yalnızca DB kapalıysa devreye girer).
 */
function ucuslariJsonKaydet($dosyaYolu, $ucuslar) {
    $klasor = dirname($dosyaYolu);
    if (!is_dir($klasor)) {
        mkdir($klasor, 0777, true);
    }

    $jsonMetni = json_encode(array_values($ucuslar), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($dosyaYolu, $jsonMetni) !== false;
}

/**
 * Yeni bir uçuşu PostgreSQL flights tablosuna (INSERT) ekler.
 */
function ucusEkle($yedekDosyaYolu, $yeniVeri) {
    $pdo = dbBaglan();

    if ($pdo !== null) {
        $sorgu = $pdo->prepare(
            'INSERT INTO flights (type, flight_no, airline, city, time, status)
             VALUES (:type, :flight_no, :airline, :city, :time, :status)'
        );
        return $sorgu->execute([
            ':type' => $yeniVeri['type'],
            ':flight_no' => $yeniVeri['flightNo'],
            ':airline' => $yeniVeri['airline'],
            ':city' => $yeniVeri['city'],
            ':time' => $yeniVeri['time'],
            ':status' => $yeniVeri['status']
        ]);
    }

    // Yedek JSON ekleme
    $ucuslar = ucuslariOku($yedekDosyaYolu);
    $yeniVeri['id'] = uniqid('flt_');
    $ucuslar[] = $yeniVeri;
    return ucuslariJsonKaydet($yedekDosyaYolu, $ucuslar);
}

/**
 * Verilen ID değerine sahip tek bir uçuşu bulup döndürür (bulunamazsa null).
 */
function ucusBul($yedekDosyaYolu, $hedefId) {
    $pdo = dbBaglan();

    if ($pdo !== null) {
        if (!ctype_digit((string) $hedefId)) {
            return null;
        }
        $sorgu = $pdo->prepare(
            'SELECT id, type, flight_no AS "flightNo", airline, city, time, status
             FROM flights
             WHERE id = :id'
        );
        $sorgu->execute([':id' => (int) $hedefId]);
        $kayit = $sorgu->fetch();
        return $kayit ?: null;
    }

    // Yedek JSON arama
    $ucuslar = ucuslariOku($yedekDosyaYolu);
    foreach ($ucuslar as $ucus) {
        if ((string) ($ucus['id'] ?? '') === (string) $hedefId) {
            return $ucus;
        }
    }
    return null;
}

/**
 * Verilen ID'ye sahip uçuşun tüm bilgilerini PostgreSQL üzerinde (UPDATE) günceller.
 */
function ucusBilgileriniGuncelle($yedekDosyaYolu, $hedefId, $yeniVeri) {
    $pdo = dbBaglan();

    if ($pdo !== null) {
        if (!ctype_digit((string) $hedefId)) {
            return false;
        }
        $sorgu = $pdo->prepare(
            'UPDATE flights
             SET type = :type,
                 flight_no = :flight_no,
                 airline = :airline,
                 city = :city,
                 time = :time,
                 status = :status
             WHERE id = :id'
        );
        return $sorgu->execute([
            ':type' => $yeniVeri['type'],
            ':flight_no' => $yeniVeri['flightNo'],
            ':airline' => $yeniVeri['airline'],
            ':city' => $yeniVeri['city'],
            ':time' => $yeniVeri['time'],
            ':status' => $yeniVeri['status'],
            ':id' => (int) $hedefId
        ]);
    }

    // Yedek JSON güncelleme
    $ucuslar = ucuslariOku($yedekDosyaYolu);
    $bulundu = false;
    foreach ($ucuslar as &$ucus) {
        if ((string) ($ucus['id'] ?? '') === (string) $hedefId) {
            $ucus['type'] = $yeniVeri['type'];
            $ucus['flightNo'] = $yeniVeri['flightNo'];
            $ucus['airline'] = $yeniVeri['airline'];
            $ucus['city'] = $yeniVeri['city'];
            $ucus['time'] = $yeniVeri['time'];
            $ucus['status'] = $yeniVeri['status'];
            $bulundu = true;
            break;
        }
    }
    unset($ucus);

    return $bulundu && ucuslariJsonKaydet($yedekDosyaYolu, $ucuslar);
}

/**
 * Verilen ID'ye sahip uçuşu PostgreSQL flights tablosundan (DELETE) siler.
 */
function ucusSil($yedekDosyaYolu, $hedefId) {
    $pdo = dbBaglan();

    if ($pdo !== null) {
        if (!ctype_digit((string) $hedefId)) {
            return false;
        }
        $sorgu = $pdo->prepare('DELETE FROM flights WHERE id = :id');
        return $sorgu->execute([':id' => (int) $hedefId]) && $sorgu->rowCount() > 0;
    }

    // Yedek JSON silme
    $ucuslar = ucuslariOku($yedekDosyaYolu);
    $onceki = count($ucuslar);
    $ucuslar = array_filter($ucuslar, function ($ucus) use ($hedefId) {
        return (string) ($ucus['id'] ?? '') !== (string) $hedefId;
    });

    return count($ucuslar) < $onceki && ucuslariJsonKaydet($yedekDosyaYolu, $ucuslar);
}
