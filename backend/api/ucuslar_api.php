<?php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/../helpers/ucus_islemleri.php';

$yedek_dosya = __DIR__ . '/../data/ucuslar_yedek.json';
$ucuslar = ucuslariOku($yedek_dosya);

echo json_encode($ucuslar, JSON_UNESCAPED_UNICODE);
