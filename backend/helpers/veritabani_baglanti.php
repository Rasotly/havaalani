<?php

// PostgreSQL veritabanına PDO bağlantısı açar ve döndürür
function dbBaglan() {
    static $pdo = null;
    static $denendi = false;

    if ($denendi) {
        return $pdo;
    }
    $denendi = true;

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

        profilSutunlariniHazirla($pdo);

        demoYolcuHazirla($pdo);
    } catch (PDOException $e) {
        $pdo = null;
    }

    return $pdo;
}

// Mevcut users tablosuna telefon, doğum tarihi ve şehir sütunlarını eksikse ekler
function profilSutunlariniHazirla($pdo) {
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(30) DEFAULT ''");
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS birth_date VARCHAR(20) DEFAULT ''");
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS city VARCHAR(80) DEFAULT ''");
    } catch (PDOException $e) {

    }
}

// users tablosu boşsa test için 1 adet demo yolcu hesabı ekler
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

    }
}
