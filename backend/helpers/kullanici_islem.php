<?php

require_once __DIR__ . '/db.php';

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
