<?php
// =====================================================================
// POSTGRESQL VERİTABANI BAĞLANTI MODÜLÜ (backend/helpers/db.php)
// PHP PDO kullanarak Docker içindeki PostgreSQL (ercan_db) veritabanına
// güvenli bağlantı sağlar.
// =====================================================================

/**
 * PostgreSQL veritabanına PDO bağlantısı açar ve döndürür.
 * Bağlantı kurulamazsa null döner (böylece sayfa çökmez).
 */
function dbBaglan() {
    static $pdo = null;
    static $denendi = false;

    if ($denendi) {
        return $pdo;
    }
    $denendi = true;

    // Docker environment değişkenlerinden (veya varsayılanlardan) ayarları oku
    $host = getenv('DB_HOST') ?: 'db';
    $port = getenv('DB_PORT') ?: '5432';
    $dbname = getenv('DB_NAME') ?: 'ercan_db';
    $user = getenv('DB_USER') ?: 'ercan_user';
    $pass = getenv('DB_PASS') ?: 'ercan_password';

    $dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);

        // Mevcut users tablosunda profil sütunları yoksa otomatik ekle (veritabanını sıfırlamaya gerek kalmaz)
        profilSutunlariniHazirla($pdo);

        // İlk açılışta demo yolcu hesabı yoksa ekle (yolcu@ecn.com / 123456)
        demoYolcuHazirla($pdo);
    } catch (PDOException $e) {
        $pdo = null;
    }

    return $pdo;
}

/**
 * Mevcut PostgreSQL users tablosuna telefon, doğum tarihi ve şehir sütunlarını güvenle ekler.
 */
function profilSutunlariniHazirla($pdo) {
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(30) DEFAULT ''");
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS birth_date VARCHAR(20) DEFAULT ''");
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS city VARCHAR(80) DEFAULT ''");
    } catch (PDOException $e) {
        // Tablo henüz oluşturulmadıysa sessizce geç
    }
}

/**
 * users tablosu tamamen boşsa sunumda test için 1 adet demo yolcu ekler.
 */
function demoYolcuHazirla($pdo) {
    try {
        $sayi = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($sayi === 0) {
            $sorgu = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :hash)'
            );
            $sorgu->execute([
                ':name' => 'Ahmet Yılmaz',
                ':email' => 'yolcu@ecn.com',
                ':hash' => password_hash('123456', PASSWORD_DEFAULT)
            ]);
        }
    } catch (PDOException $e) {
        // Tablo henüz hazır değilse sessizce geç
    }
}
