<?php

// SMTP sunucusundan gelen çok satırlı yanıtı okuyup döndürür
function smtpYanitOku($baglanti) {
    $yanit = '';
    while ($satir = fgets($baglanti, 515)) {
        $yanit .= $satir;

        if (isset($satir[3]) && $satir[3] === ' ') {
            break;
        }
    }
    return $yanit;
}

// SMTP sunucusuna komut gönderir ve beklenen durum kodunu doğrular
function smtpKomutGonder($baglanti, $komut, $beklenenKodlar) {
    if ($komut !== null) {
        fwrite($baglanti, $komut . "\r\n");
    }

    $yanit = smtpYanitOku($baglanti);
    $durumKodu = (int) substr($yanit, 0, 3);

    return in_array($durumKodu, $beklenenKodlar, true);
}

// Verilen SMTP ayarlarıyla alıcıya UTF-8 destekli doğrulama e-postası gönderir
function smtpEpostaGonder($ayarlar, $aliciEposta, $konu, $mesajIcerigi) {
    $host = trim($ayarlar['host'] ?? '');
    $port = (int) ($ayarlar['port'] ?? 587);
    $kullanici = trim($ayarlar['user'] ?? '');
    $sifre = (string) ($ayarlar['pass'] ?? '');
    $gonderenAdi = trim($ayarlar['from_name'] ?? 'Ercan Havalimanı (ECN)');

    if ($host === '' || $kullanici === '' || $sifre === '') {
        return false;
    }

    $adres = ($port === 465) ? "ssl://{$host}:{$port}" : "tcp://{$host}:{$port}";
    $baglanti = @stream_socket_client($adres, $hataNo, $hataMetni, 12);

    if (!$baglanti) {
        return false;
    }

    stream_set_timeout($baglanti, 12);

    if (!smtpKomutGonder($baglanti, null, [220])) {
        fclose($baglanti);
        return false;
    }

    if (!smtpKomutGonder($baglanti, 'EHLO localhost', [250])) {
        fclose($baglanti);
        return false;
    }

    if ($port === 587) {
        if (!smtpKomutGonder($baglanti, 'STARTTLS', [220])) {
            fclose($baglanti);
            return false;
        }

        if (!@stream_socket_enable_crypto($baglanti, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($baglanti);
            return false;
        }

        if (!smtpKomutGonder($baglanti, 'EHLO localhost', [250])) {
            fclose($baglanti);
            return false;
        }
    }

    if (
        !smtpKomutGonder($baglanti, 'AUTH LOGIN', [334]) ||
        !smtpKomutGonder($baglanti, base64_encode($kullanici), [334]) ||
        !smtpKomutGonder($baglanti, base64_encode($sifre), [235])
    ) {
        fclose($baglanti);
        return false;
    }

    if (
        !smtpKomutGonder($baglanti, "MAIL FROM:<{$kullanici}>", [250]) ||
        !smtpKomutGonder($baglanti, "RCPT TO:<{$aliciEposta}>", [250, 251]) ||
        !smtpKomutGonder($baglanti, 'DATA', [354])
    ) {
        fclose($baglanti);
        return false;
    }

    $kodluKonu = '=?UTF-8?B?' . base64_encode($konu) . '?=';
    $kodluGonderen = '=?UTF-8?B?' . base64_encode($gonderenAdi) . '?=';

    $basliklar = [
        "From: {$kodluGonderen} <{$kullanici}>",
        "To: <{$aliciEposta}>",
        "Subject: {$kodluKonu}",
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64'
    ];

    $govde = implode("\r\n", $basliklar) . "\r\n\r\n" . chunk_split(base64_encode($mesajIcerigi)) . "\r\n.";

    $gonderildi = smtpKomutGonder($baglanti, $govde, [250]);
    smtpKomutGonder($baglanti, 'QUIT', [221]);
    fclose($baglanti);

    return $gonderildi;
}
