<?php
// =====================================================================
// KAYITLI YOLCU (KULLANICI) İŞLEMLERİ MODÜLÜ (backend/helpers/kullanici_islem.php)
// Admin panelinde PostgreSQL "users" tablosundaki kayıtlı kullanıcıları
// listeleme ve silme işlemlerini PDO Prepared Statements ile yürütür.
// =====================================================================

require_once __DIR__ . '/db.php';

/**
 * PostgreSQL "users" tablosundaki tüm kayıtlı kullanıcıları en yeniden eskiye sıralar.
 * Güvenlik için şifre özeti (password_hash) sorguya dahil edilmez.
 */
function kullanicilariOku() {
    $pdo = dbBaglan();
    if ($pdo === null) {
        return [];
    }

    try {
        $sorgu = $pdo->query(
            'SELECT id, name, email, phone, city, created_at
             FROM users
             ORDER BY id DESC'
        );
        return $sorgu->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Verilen ID'ye sahip kullanıcıyı PostgreSQL "users" tablosundan siler.
 */
function kullaniciSil($hedefId) {
    $pdo = dbBaglan();
    if ($pdo === null || !ctype_digit((string) $hedefId)) {
        return false;
    }

    try {
        $sorgu = $pdo->prepare('DELETE FROM users WHERE id = :id');
        return $sorgu->execute([':id' => (int) $hedefId]) && $sorgu->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}
