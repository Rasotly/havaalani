-- =====================================================================
-- ERCAN HAVALİMANI (ECN) - POSTGRESQL VERİTABANI TABLOLARI
-- Docker ilk açıldığında otomatik olarak çalışır ve tabloları oluşturur.
-- =====================================================================

-- 1. KAYITLI YOLCULAR TABLOSU (Kayıt Ol formundan gelen kullanıcılar)
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(30) DEFAULT '',
    birth_date VARCHAR(20) DEFAULT '',
    city VARCHAR(80) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. UÇUŞ BİLGİLERİ TABLOSU (Admin panelinden yönetilen giden/gelen uçuşlar)
CREATE TABLE IF NOT EXISTS flights (
    id SERIAL PRIMARY KEY,
    type VARCHAR(10) NOT NULL CHECK (type IN ('giden', 'gelen')),
    flight_no VARCHAR(20) NOT NULL,
    airline VARCHAR(80) NOT NULL,
    city VARCHAR(100) NOT NULL,
    time VARCHAR(10) NOT NULL,
    status VARCHAR(40) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Başlangıç örnek uçuş verileri (tablo boşsa eklenir)
INSERT INTO flights (type, flight_no, airline, city, time, status)
SELECT * FROM (VALUES
    ('giden', 'TK961', 'Turkish Airlines', 'Istanbul (IST)', '18:00', 'Zamanında'),
    ('giden', 'PC1853', 'Pegasus', 'Izmir (ADB)', '18:30', 'Gecikmeli'),
    ('giden', 'VF123', 'AJet', 'Ankara (ESB)', '19:15', 'Zamanında'),
    ('giden', 'PC1900', 'Pegasus', 'Istanbul (SAW)', '20:00', 'İptal'),
    ('giden', 'TK963', 'Turkish Airlines', 'Istanbul (IST)', '20:45', 'Kapı Kapandı'),
    ('gelen', 'TK960', 'Turkish Airlines', 'Istanbul (IST)', '17:20', 'Zamanında'),
    ('gelen', 'PC1852', 'Pegasus', 'Izmir (ADB)', '17:55', 'Gecikmeli'),
    ('gelen', 'VF204', 'AJet', 'Ankara (ESB)', '18:40', 'Zamanında'),
    ('gelen', 'XQ710', 'SunExpress', 'Antalya (AYT)', '19:10', 'Kapı Kapandı'),
    ('gelen', 'PC1924', 'Pegasus', 'Adana (COV)', '20:15', 'İptal')
) AS baslangic(type, flight_no, airline, city, time, status)
WHERE NOT EXISTS (SELECT 1 FROM flights);
