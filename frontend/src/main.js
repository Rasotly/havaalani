import './style.css';

// =====================================================================
// VARSAYILAN (YEDEK / FALLBACK) UÇUŞ VERİLERİ VE PHP API ADRESİ
// PHP sunucusu çalışmıyorsa sayfa boş kalmaz, bu örnek veriler gösterilir.
// =====================================================================

// Docker/PHP sunucusu adresi: Vite geliştirme portundaysak localhost:8080 kullanılır
const PHP_SUNUCU_URL = window.location.port === "4141" ? "http://localhost:8080" : "";
const UCUS_API_URL = `${PHP_SUNUCU_URL}/backend/api/flights.php`;
const AUTH_API_URL = `${PHP_SUNUCU_URL}/backend/api/auth.php`;

// Ercan Havalimanı'ndan kalkacak (Giden Yolcu) varsayılan örnek uçuşlar
const varsayilanGidenUcuslar = [
    { flightNo: "TK961", airline: "Turkish Airlines", city: "Istanbul (IST)", time: "18:00", status: "Zamanında" },
    { flightNo: "PC1853", airline: "Pegasus", city: "Izmir (ADB)", time: "18:30", status: "Gecikmeli" },
    { flightNo: "VF123", airline: "AJet", city: "Ankara (ESB)", time: "19:15", status: "Zamanında" },
    { flightNo: "PC1900", airline: "Pegasus", city: "Istanbul (SAW)", time: "20:00", status: "İptal" },
    { flightNo: "TK963", airline: "Turkish Airlines", city: "Istanbul (IST)", time: "20:45", status: "Kapı Kapandı" }
];

// Ercan Havalimanı'na inecek (Gelen Yolcu) varsayılan örnek uçuşlar
const varsayilanGelenUcuslar = [
    { flightNo: "TK960", airline: "Turkish Airlines", city: "Istanbul (IST)", time: "17:20", status: "Zamanında" },
    { flightNo: "PC1852", airline: "Pegasus", city: "Izmir (ADB)", time: "17:55", status: "Gecikmeli" },
    { flightNo: "VF204", airline: "AJet", city: "Ankara (ESB)", time: "18:40", status: "Zamanında" },
    { flightNo: "XQ710", airline: "SunExpress", city: "Antalya (AYT)", time: "19:10", status: "Kapı Kapandı" },
    { flightNo: "PC1924", airline: "Pegasus", city: "Adana (COV)", time: "20:15", status: "İptal" }
];

// Ekranda gösterilen aktif uçuş listeleri (API'den veri gelince güncellenir)
let gidenUcuslar = [...varsayilanGidenUcuslar];
let gelenUcuslar = [...varsayilanGelenUcuslar];

// =====================================================================
// YARDIMCI FONKSİYONLAR
// =====================================================================

// Arama sırasında büyük/küçük harf ve Türkçe karakter (İ/ı) farkını ortadan kaldırır
function aramayaHazirla(metin) {
    return metin
        .toLocaleLowerCase("tr-TR")
        .replace(/ı/g, "i")
        .trim();
}

// Uçuş durumuna göre uygun rozet (badge) CSS sınıfını döndürür
function durumRozetSinifiBul(durum) {
    if (durum === "Zamanında") return "rozet-zamaninda";
    if (durum === "Gecikmeli") return "rozet-gecikmeli";
    if (durum === "İptal") return "rozet-iptal";
    if (durum === "Kapı Kapandı") return "rozet-kapandi";
    return "rozet-kapandi";
}

// Ercan Havalimanı (Lefkoşa) için Open-Meteo API adresi (API anahtarı gerektirmez)
const HAVA_DURUMU_API_URL =
    "https://api.open-meteo.com/v1/forecast?latitude=35.1547&longitude=33.4961&current_weather=true";

// İnternet yoksa veya API erişilemezse gösterilecek yedek hava durumu bilgisi
const YEDEK_HAVA_DURUMU = "☀️ 21°C • Açık (ECN)";

// Open-Meteo sayısal hava durumu kodunu (WMO) Türkçe açıklamaya ve emojiye çevirir
function havaDurumuKoduCevir(kod) {
    if (kod === 0) return { ikon: "☀️", aciklama: "Açık" };
    if (kod >= 1 && kod <= 3) return { ikon: "⛅", aciklama: "Parçalı Bulutlu" };
    if (kod === 45 || kod === 48) return { ikon: "🌫️", aciklama: "Sisli" };
    if (kod >= 51 && kod <= 57) return { ikon: "🌦️", aciklama: "Çiseleyen Yağmur" };
    if (kod >= 61 && kod <= 67) return { ikon: "🌧️", aciklama: "Yağmurlu" };
    if (kod >= 71 && kod <= 77) return { ikon: "❄️", aciklama: "Karlı" };
    if (kod >= 80 && kod <= 82) return { ikon: "🌧️", aciklama: "Sağanak Yağışlı" };
    if (kod >= 95 && kod <= 99) return { ikon: "⛈️", aciklama: "Fırtınalı" };
    return { ikon: "🌤️", aciklama: "Az Bulutlu" };
}

// Kıbrıs/Ercan yerel saatini (Europe/Nicosia) ve kısa tarihi her saniye günceller
function canliSaatVeTarihBaslat(tarihElemani, saatElemani) {
    if (!saatElemani) return;

    function zamaniGuncelle() {
        const simdi = new Date();

        // Ercan yerel saatini SS:DD:SS biçiminde yazdır
        saatElemani.textContent = simdi.toLocaleTimeString("tr-TR", {
            timeZone: "Europe/Nicosia",
            hour: "2-digit",
            minute: "2-digit",
            second: "2-digit"
        });

        // Kısa tarihi (örn. 13 Aralık 2026) yazdır
        if (tarihElemani) {
            tarihElemani.textContent = simdi.toLocaleDateString("tr-TR", {
                timeZone: "Europe/Nicosia",
                day: "numeric",
                month: "long",
                year: "numeric"
            });
        }
    }

    // Sayfa açılır açılmaz göster ve her 1 saniyede bir yenile
    zamaniGuncelle();
    const zamanlayici = setInterval(zamaniGuncelle, 1000);

    // Sayfadan ayrılırken zamanlayıcıyı temizle
    window.addEventListener("beforeunload", () => clearInterval(zamanlayici));
}

// Open-Meteo servisinden Ercan Havalimanı anlık hava durumunu fetch() ile çeker
async function havaDurumuGetir(havaElemani) {
    if (!havaElemani) return;

    havaElemani.textContent = "Hava durumu yükleniyor...";

    try {
        const yanit = await fetch(HAVA_DURUMU_API_URL);

        // HTTP yanıtı başarısızsa hata fırlatıp yedek (fallback) veriye geç
        if (!yanit.ok) {
            throw new Error("Hava durumu servisine ulaşılamadı.");
        }

        const veri = await yanit.json();
        const anlikHava = veri.current_weather;

        if (!anlikHava) {
            throw new Error("Anlık hava verisi bulunamadı.");
        }

        const sicaklik = Math.round(anlikHava.temperature);
        const ruzgar = Math.round(anlikHava.windspeed);
        const durum = havaDurumuKoduCevir(anlikHava.weathercode);

        // Örn: "☀️ 22°C • Açık • Rüzgar: 12 km/s"
        havaElemani.textContent = `${durum.ikon} ${sicaklik}°C • ${durum.aciklama} • Rüzgar: ${ruzgar} km/s`;
    } catch (hata) {
        // Çevrimdışı durumda veya API hatasında sayfa bozulmadan yedek bilgi gösterilir
        havaElemani.textContent = YEDEK_HAVA_DURUMU;
    }
}

// =====================================================================
// KULLANICI OTURUMU YARDIMCI FONKSİYONLARI
// Kayıt ve giriş işlemleri PHP + PostgreSQL (backend/api/auth.php)
// üzerinden yapılır; sadece aktif oturum bilgisi F5 yenilemelerinde
// hatırlanması için localStorage'da tutulur.
// =====================================================================

const AKTIF_KULLANICI_ANAHTAR = "ecn_current_user";

// Aktif oturumdaki kullanıcı bilgisini localStorage'dan okur
function aktifKullaniciyiGetir() {
    try {
        const veri = localStorage.getItem(AKTIF_KULLANICI_ANAHTAR);
        return veri ? JSON.parse(veri) : null;
    } catch {
        return null;
    }
}

// Giriş yapan kullanıcıyı sayfa yenilense de hatırlanması için localStorage'a yazar
function aktifKullaniciyiKaydet(kullanici) {
    const oturumVerisi = {
        id: kullanici.id,
        name: kullanici.name,
        email: kullanici.email,
        phone: kullanici.phone || "",
        birth_date: kullanici.birth_date || "",
        city: kullanici.city || ""
    };
    localStorage.setItem(AKTIF_KULLANICI_ANAHTAR, JSON.stringify(oturumVerisi));
}

// Çıkış yapıldığında aktif oturumu localStorage'dan siler
function oturumuTemizle() {
    localStorage.removeItem(AKTIF_KULLANICI_ANAHTAR);
}

// Temel e-posta formatı doğrulaması yapar
function epostaGecerliMi(eposta) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(eposta);
}

// =====================================================================
// ANA UYGULAMA MANTIĞI (DOM YÜKLENDİĞİNDE ÇALIŞIR)
// =====================================================================
document.addEventListener("DOMContentLoaded", () => {
    // Sayfadaki HTML elemanlarını seçiyoruz
    const flightsBody = document.getElementById("flights-body");
    const aramaFormu = document.getElementById("arama-formu");
    const aramaKutusu = document.getElementById("ucus-arama");
    const sekmeButonlari = document.querySelectorAll(".sekme-buton");
    const sehirSutunBaslik = document.getElementById("sehir-sutun-baslik");
    const ucusBolumu = document.getElementById("ucus-bilgileri");
    const canliTarihElemani = document.getElementById("canli-tarih");
    const canliSaatElemani = document.getElementById("canli-saat");
    const canliHavaElemani = document.getElementById("canli-hava");

    // Ercan canlı yerel saat, tarih ve anlık hava durumunu başlat
    canliSaatVeTarihBaslat(canliTarihElemani, canliSaatElemani);
    havaDurumuGetir(canliHavaElemani);

    // Kullanıcının o an seçtiği sekme ("giden" veya "gelen")
    let aktifSekme = "giden";

    // Aktif sekmeye ve arama metnine göre tabloyu ekrana çizen fonksiyon
    function tabloGuncelle() {
        if (!flightsBody) return;

        // 1. Aktif sekmeye göre doğru uçuş listesini seç
        const aktifListe = aktifSekme === "giden" ? gidenUcuslar : gelenUcuslar;

        // 2. Arama kutusundaki metni al ve normalize et
        const arananMetin = aramayaHazirla(aramaKutusu ? aramaKutusu.value : "");

        // 3. Uçuş numarası, havayolu veya şehir adına göre filtrele
        const filtrelenmisUcuslar = aktifListe.filter((ucus) => {
            if (!arananMetin) return true;

            const ucusNo = aramayaHazirla(ucus.flightNo);
            const havayolu = aramayaHazirla(ucus.airline);
            const sehir = aramayaHazirla(ucus.city);

            return (
                ucusNo.includes(arananMetin) ||
                havayolu.includes(arananMetin) ||
                sehir.includes(arananMetin)
            );
        });

        // 4. Eski satırları temizle
        flightsBody.innerHTML = "";

        // 5. Eşleşen uçuş yoksa kullanıcıya bilgi mesajı göster
        if (filtrelenmisUcuslar.length === 0) {
            flightsBody.innerHTML = `
                <tr>
                    <td colspan="5" class="bilgi-satiri">Aramanızla eşleşen uçuş bulunamadı.</td>
                </tr>
            `;
            return;
        }

        // 6. Filtrelenen her uçuş için bir tablo satırı (tr) oluştur
        filtrelenmisUcuslar.forEach((ucus) => {
            const tr = document.createElement("tr");
            const rozetSinifi = durumRozetSinifiBul(ucus.status);

            const tdUcusNo = document.createElement("td");
            tdUcusNo.className = "ucus-no";
            tdUcusNo.textContent = ucus.flightNo;

            const tdHavayolu = document.createElement("td");
            tdHavayolu.textContent = ucus.airline;

            const tdSehir = document.createElement("td");
            tdSehir.textContent = ucus.city;

            const tdSaat = document.createElement("td");
            tdSaat.textContent = ucus.time;

            const tdDurum = document.createElement("td");
            const rozet = document.createElement("span");
            rozet.className = `durum-rozeti ${rozetSinifi}`;
            rozet.textContent = ucus.status;
            tdDurum.appendChild(rozet);

            tr.append(tdUcusNo, tdHavayolu, tdSehir, tdSaat, tdDurum);
            flightsBody.appendChild(tr);
        });
    }

    // "Giden Yolcu" ve "Gelen Yolcu" sekmelerine tıklama olayını bağla
    sekmeButonlari.forEach((buton) => {
        buton.addEventListener("click", () => {
            aktifSekme = buton.dataset.tur;

            // Aktif sekme görünümünü güncelle
            sekmeButonlari.forEach((b) => {
                b.classList.remove("aktif");
                b.setAttribute("aria-selected", "false");
            });
            buton.classList.add("aktif");
            buton.setAttribute("aria-selected", "true");

            // Şehir sütun başlığını sekmeye göre değiştir
            if (sehirSutunBaslik) {
                sehirSutunBaslik.textContent = aktifSekme === "giden" ? "Nereye" : "Nereden";
            }

            // Tabloyu yeni sekmeye göre yeniden çiz
            tabloGuncelle();
        });
    });

    // Arama kutusuna her harf yazıldığında tabloyu anında filtrele
    if (aramaKutusu) {
        aramaKutusu.addEventListener("input", tabloGuncelle);
    }

    // "Ara" butonuna tıklandığında sayfa yenilenmesini engelle ve uçuş panosuna kaydır
    if (aramaFormu) {
        aramaFormu.addEventListener("submit", (event) => {
            event.preventDefault();
            tabloGuncelle();
            if (ucusBolumu) {
                ucusBolumu.scrollIntoView({ behavior: "smooth" });
            }
        });
    }

    // PHP API (backend/api/flights.php) üzerinden güncel uçuşları çeker; ulaşamazsa yedek veriyi korur
    async function ucuslariSunucudanGetir() {
        // Dosya doğrudan tarayıcıda (file://) açıldıysa yedek verilerle devam et
        if (window.location.protocol === "file:") {
            return;
        }

        try {
            const yanit = await fetch(UCUS_API_URL);
            if (!yanit.ok) {
                throw new Error("Uçuş API yanıt vermedi.");
            }

            const tumUcuslar = await yanit.json();
            if (!Array.isArray(tumUcuslar)) {
                throw new Error("Beklenmeyen veri formatı.");
            }

            // Gelen veriyi "giden" ve "gelen" listelerine ayır ve tabloyu yenile
            gidenUcuslar = tumUcuslar.filter((ucus) => ucus.type !== "gelen");
            gelenUcuslar = tumUcuslar.filter((ucus) => ucus.type === "gelen");
            tabloGuncelle();
        } catch {
            // PHP sunucusu kapalıysa konsola hata basıp bozmadan varsayılan veriler gösterilir
            gidenUcuslar = [...varsayilanGidenUcuslar];
            gelenUcuslar = [...varsayilanGelenUcuslar];
            tabloGuncelle();
        }
    }

    // Site doğrudan PHP sunucusundan açıldıysa Admin Paneli linkini göreceli yola ayarla
    const adminPaneliLink = document.getElementById("admin-paneli-link");
    if (adminPaneliLink && PHP_SUNUCU_URL === "" && window.location.protocol !== "file:") {
        adminPaneliLink.href = "/backend/admin/login.php";
    }

    // Sayfa ilk açıldığında tabloyu çiz ve ardından PHP API'den canlı verileri çek
    tabloGuncelle();
    ucuslariSunucudanGetir();

    // =================================================================
    // YOLCU GİRİŞ YAP / KAYIT OL (AUTH) MODALI VE OTURUM YÖNETİMİ
    // =================================================================
    const girisAcButon = document.getElementById("giris-ac-buton");
    const kullaniciAlani = document.getElementById("kullanici-alani");
    const kullaniciSelamlama = document.getElementById("kullanici-selamlama");
    const cikisButon = document.getElementById("cikis-buton");

    const authModal = document.getElementById("auth-modal");
    const modalKapatButon = document.getElementById("modal-kapat");
    const authSekmeButonlari = document.querySelectorAll(".auth-sekme-buton");
    const authMesajKutusu = document.getElementById("auth-mesaj");

    const girisFormu = document.getElementById("giris-formu");
    const kayitFormu = document.getElementById("kayit-formu");
    const girisEpostaInput = document.getElementById("giris-eposta");
    const girisSifreInput = document.getElementById("giris-sifre");
    const sifreGosterButon = document.getElementById("sifre-goster-buton");

    const kayitAdInput = document.getElementById("kayit-ad");
    const kayitEpostaInput = document.getElementById("kayit-eposta");
    const kayitSifreInput = document.getElementById("kayit-sifre");
    const kayitSifreTekrarInput = document.getElementById("kayit-sifre-tekrar");
    const kayitGonderButon = document.getElementById("kayit-gonder-buton");

    const dogrulamaFormu = document.getElementById("dogrulama-formu");
    const dogrulamaBilgi = document.getElementById("dogrulama-bilgi");
    const dogrulamaKoduInput = document.getElementById("dogrulama-kodu");
    const dogrulamaOnaylaButon = document.getElementById("dogrulama-onayla-buton");
    const kodTekrarGonderButon = document.getElementById("kod-tekrar-gonder");
    const dogrulamaGeriButon = document.getElementById("dogrulama-geri-buton");

    // E-posta onayı bekleyen form verisi (yeni kod istemek için geçici tutulur; kod yalnızca PHP oturumundadır)
    let bekleyenFormVerisi = null;

    // Form içi hata veya başarı mesajı gösterir
    function authMesajGoster(metin, tur) {
        if (!authMesajKutusu) return;
        authMesajKutusu.textContent = metin;
        authMesajKutusu.className = `auth-mesaj ${tur}`;
    }

    // Form içi mesaj kutusunu gizler
    function authMesajTemizle() {
        if (!authMesajKutusu) return;
        authMesajKutusu.textContent = "";
        authMesajKutusu.className = "auth-mesaj gizli";
    }

    // Navbar'ı kullanıcının oturum durumuna göre günceller
    function navbarOturumGuncelle() {
        const aktifKullanici = aktifKullaniciyiGetir();

        if (aktifKullanici) {
            const ilkAd = aktifKullanici.name.trim().split(" ")[0];
            if (kullaniciSelamlama) {
                kullaniciSelamlama.textContent = `Merhaba, ${ilkAd}`;
            }
            if (girisAcButon) girisAcButon.classList.add("gizli");
            if (kullaniciAlani) kullaniciAlani.classList.remove("gizli");
        } else {
            if (girisAcButon) girisAcButon.classList.remove("gizli");
            if (kullaniciAlani) kullaniciAlani.classList.add("gizli");
        }
    }

    // Modal içinde "Giriş Yap" veya "Kayıt Ol" sekmesini aktif eder
    function authSekmeDegistir(hedefSekme, mesajiKoru = false) {
        if (!mesajiKoru) {
            authMesajTemizle();
        }

        authSekmeButonlari.forEach((buton) => {
            const seciliMi = buton.dataset.authSekme === hedefSekme;
            buton.classList.toggle("aktif", seciliMi);
            buton.setAttribute("aria-selected", seciliMi ? "true" : "false");
        });

        if (girisFormu && kayitFormu) {
            girisFormu.classList.toggle("gizli", hedefSekme !== "giris");
            kayitFormu.classList.toggle("gizli", hedefSekme !== "kayit");
        }

        // Sekme değiştiğinde doğrulama ekranını gizle
        if (dogrulamaFormu) {
            dogrulamaFormu.classList.add("gizli");
        }
    }

    // Auth modalını açar
    function modalAc() {
        if (!authModal) return;
        bekleyenFormVerisi = null;
        authSekmeDegistir("giris");
        authModal.classList.remove("gizli");
    }

    // Auth modalını kapatır ve mesajları sıfırlar
    function modalKapat() {
        if (!authModal) return;
        bekleyenFormVerisi = null;
        authModal.classList.add("gizli");
        if (dogrulamaFormu) dogrulamaFormu.classList.add("gizli");
        authMesajTemizle();
    }

    // Navbar "Giriş Yap" butonuna tıklayınca modalı aç
    if (girisAcButon) {
        girisAcButon.addEventListener("click", modalAc);
    }

    // Kapatma (X) butonuna tıklayınca modalı kapat
    if (modalKapatButon) {
        modalKapatButon.addEventListener("click", modalKapat);
    }

    // Karartılmış dış alana tıklayınca modalı kapat
    if (authModal) {
        authModal.addEventListener("click", (event) => {
            if (event.target === authModal) {
                modalKapat();
            }
        });
    }

    // ESC tuşuna basılınca açık olan modalı kapat
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && authModal && !authModal.classList.contains("gizli")) {
            modalKapat();
        }
    });

    // Modal içi "Giriş Yap" / "Kayıt Ol" sekmelerine tıklama olayını bağla
    authSekmeButonlari.forEach((buton) => {
        buton.addEventListener("click", () => {
            authSekmeDegistir(buton.dataset.authSekme);
        });
    });

    // Giriş formundaki şifre göster/gizle göz ikonunu çalıştır
    if (sifreGosterButon && girisSifreInput) {
        sifreGosterButon.addEventListener("click", () => {
            const gizliMi = girisSifreInput.type === "password";
            girisSifreInput.type = gizliMi ? "text" : "password";
            sifreGosterButon.classList.toggle("gorunur", gizliMi);
            sifreGosterButon.setAttribute("aria-label", gizliMi ? "Şifreyi Gizle" : "Şifreyi Göster");
        });
    }

    // Giriş Yap formu doğrulama ve PHP + PostgreSQL üzerinden oturum açma
    if (girisFormu) {
        girisFormu.addEventListener("submit", async (event) => {
            event.preventDefault();

            const eposta = girisEpostaInput.value.trim().toLowerCase();
            const sifre = girisSifreInput.value;

            if (!eposta || !sifre) {
                authMesajGoster("Lütfen e-posta ve şifre alanlarını doldurun.", "hata");
                return;
            }

            try {
                const yanit = await fetch(AUTH_API_URL, {
                    method: "POST",
                    credentials: "include",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        action: "login",
                        email: eposta,
                        password: sifre
                    })
                });

                const sonuc = await yanit.json();
                if (!yanit.ok || !sonuc.ok) {
                    authMesajGoster(sonuc.message || "E-posta veya şifre hatalı.", "hata");
                    return;
                }

                // Oturumu kaydet, Navbar'ı güncelle ve modalı kapat
                aktifKullaniciyiKaydet(sonuc.user);
                girisFormu.reset();
                girisSifreInput.type = "password";
                if (sifreGosterButon) sifreGosterButon.classList.remove("gorunur");
                navbarOturumGuncelle();
                modalKapat();
            } catch {
                authMesajGoster("Sunucuya bağlanılamadı. Docker PHP/PostgreSQL servislerinin çalıştığından emin olun.", "hata");
            }
        });
    }

    // 1. Adım: PHP sunucusuna (send_code) istek atıp MX/çift kayıt kontrolü ve 6 haneli OTP gönderimi başlatır
    async function dogrulamaKoduIste(adSoyad, eposta, sifre, sifreTekrar) {
        const yanit = await fetch(AUTH_API_URL, {
            method: "POST",
            credentials: "include",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                action: "send_code",
                name: adSoyad,
                email: eposta,
                password: sifre,
                password_confirm: sifreTekrar
            })
        });

        const sonuc = await yanit.json();
        return { ok: yanit.ok && sonuc.ok, sonuc };
    }

    // Kayıt Ol formu: ön doğrulamaları yapıp PHP üzerinden 6 haneli doğrulama kodu ister
    if (kayitFormu) {
        kayitFormu.addEventListener("submit", async (event) => {
            event.preventDefault();

            const adSoyad = kayitAdInput.value.trim();
            const eposta = kayitEpostaInput.value.trim().toLowerCase();
            const sifre = kayitSifreInput.value;
            const sifreTekrar = kayitSifreTekrarInput.value;

            if (!adSoyad || !eposta || !sifre || !sifreTekrar) {
                authMesajGoster("Lütfen tüm alanları eksiksiz doldurun.", "hata");
                return;
            }

            if (!epostaGecerliMi(eposta)) {
                authMesajGoster("Geçersiz veya var olmayan bir e-posta adresi girdiniz.", "hata");
                return;
            }

            if (sifre.length < 6) {
                authMesajGoster("Şifre en az 6 karakter olmalıdır.", "hata");
                return;
            }

            if (sifre !== sifreTekrar) {
                authMesajGoster("Şifreler birbiriyle eşleşmiyor.", "hata");
                return;
            }

            if (kayitGonderButon) {
                kayitGonderButon.disabled = true;
                kayitGonderButon.textContent = "Doğrulama kodu gönderiliyor...";
            }

            try {
                const { ok, sonuc } = await dogrulamaKoduIste(adSoyad, eposta, sifre, sifreTekrar);

                if (!ok) {
                    authMesajGoster(sonuc.message || "Doğrulama kodu gönderilemedi.", "hata");
                    return;
                }

                // Kod PHP oturumunda saklandı; kullanıcıyı 2. adıma (kod giriş ekranı) geçir
                bekleyenFormVerisi = { adSoyad, eposta, sifre, sifreTekrar };
                kayitFormu.classList.add("gizli");
                if (dogrulamaFormu) dogrulamaFormu.classList.remove("gizli");
                if (dogrulamaKoduInput) {
                    dogrulamaKoduInput.value = "";
                    dogrulamaKoduInput.focus();
                }
                if (dogrulamaBilgi) {
                    dogrulamaBilgi.innerHTML = "";
                    const strongEmail = document.createElement("strong");
                    strongEmail.textContent = eposta;
                    dogrulamaBilgi.append(
                        strongEmail,
                        " adresine gönderilen 6 haneli kodu girin (kod 5 dakika geçerlidir)."
                    );
                }
                authMesajGoster(sonuc.message || "Doğrulama kodu e-posta adresinize gönderildi.", "basari");
            } catch {
                authMesajGoster("Sunucuya bağlanılamadı. Docker PHP sunucusunun çalıştığından emin olun.", "hata");
            } finally {
                if (kayitGonderButon) {
                    kayitGonderButon.disabled = false;
                    kayitGonderButon.textContent = "Doğrulama Kodu Gönder";
                }
            }
        });
    }

    // 2. Adım: Girilen 6 haneli kodu PHP oturumundaki kodla doğrulayıp kaydı tamamlar
    if (dogrulamaFormu) {
        dogrulamaFormu.addEventListener("submit", async (event) => {
            event.preventDefault();

            const girilenKod = dogrulamaKoduInput ? dogrulamaKoduInput.value.trim() : "";

            if (!/^\d{6}$/.test(girilenKod)) {
                authMesajGoster("Lütfen e-postanıza gelen 6 haneli sayısal kodu girin.", "hata");
                return;
            }

            if (dogrulamaOnaylaButon) {
                dogrulamaOnaylaButon.disabled = true;
                dogrulamaOnaylaButon.textContent = "Doğrulanıyor...";
            }

            try {
                const yanit = await fetch(AUTH_API_URL, {
                    method: "POST",
                    credentials: "include",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        action: "verify_register",
                        code: girilenKod
                    })
                });

                const sonuc = await yanit.json();
                if (!yanit.ok || !sonuc.ok) {
                    authMesajGoster(sonuc.message || "Doğrulama kodu hatalı.", "hata");
                    return;
                }

                // Kayıt tamamlandı: formları sıfırla ve Giriş Yap sekmesine yönlendir
                const kayitliEposta = sonuc.email || (bekleyenFormVerisi ? bekleyenFormVerisi.eposta : "");
                bekleyenFormVerisi = null;
                kayitFormu.reset();
                dogrulamaFormu.reset();
                if (girisEpostaInput) girisEpostaInput.value = kayitliEposta;
                authSekmeDegistir("giris", true);
                authMesajGoster(sonuc.message || "Kayıt başarıyla tamamlandı, şimdi giriş yapabilirsiniz.", "basari");
            } catch {
                authMesajGoster("Sunucuya bağlanılamadı. Docker PHP sunucusunun çalıştığından emin olun.", "hata");
            } finally {
                if (dogrulamaOnaylaButon) {
                    dogrulamaOnaylaButon.disabled = false;
                    dogrulamaOnaylaButon.textContent = "Kodu Doğrula ve Kaydı Tamamla";
                }
            }
        });
    }

    // "Yeni Kod Gönder" butonu -> PHP üzerinden yeni 6 haneli kod üretip gönderir
    if (kodTekrarGonderButon) {
        kodTekrarGonderButon.addEventListener("click", async () => {
            if (!bekleyenFormVerisi) {
                authSekmeDegistir("kayit");
                return;
            }

            kodTekrarGonderButon.disabled = true;
            try {
                const { ok, sonuc } = await dogrulamaKoduIste(
                    bekleyenFormVerisi.adSoyad,
                    bekleyenFormVerisi.eposta,
                    bekleyenFormVerisi.sifre,
                    bekleyenFormVerisi.sifreTekrar
                );
                if (!ok) {
                    authMesajGoster(sonuc.message || "Yeni kod gönderilemedi.", "hata");
                    return;
                }
                if (dogrulamaKoduInput) dogrulamaKoduInput.value = "";
                authMesajGoster("Yeni 6 haneli doğrulama kodu e-postanıza gönderildi.", "basari");
            } catch {
                authMesajGoster("Sunucuya bağlanılamadı. Lütfen tekrar deneyin.", "hata");
            } finally {
                kodTekrarGonderButon.disabled = false;
            }
        });
    }

    // "Bilgileri Düzenle / Geri Dön" butonu -> kayıt formuna geri döner
    if (dogrulamaGeriButon) {
        dogrulamaGeriButon.addEventListener("click", () => {
            authMesajTemizle();
            if (dogrulamaFormu) dogrulamaFormu.classList.add("gizli");
            if (kayitFormu) kayitFormu.classList.remove("gizli");
        });
    }

    // "Çıkış Yap" butonuna basıldığında hem tarayıcı hem PHP oturumunu kapat
    if (cikisButon) {
        cikisButon.addEventListener("click", () => {
            oturumuTemizle();
            navbarOturumGuncelle();
            fetch(AUTH_API_URL, {
                method: "POST",
                credentials: "include",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ action: "logout" })
            }).catch(() => {});
        });
    }

    // =================================================================
    // YOLCU PROFİL DÜZENLEME VE ŞİFRE DEĞİŞTİRME MODALI
    // =================================================================
    const profilAcButon = document.getElementById("profil-ac-buton");
    const profilModal = document.getElementById("profil-modal");
    const profilModalKapatButon = document.getElementById("profil-modal-kapat");
    const profilSekmeButonlari = document.querySelectorAll(".profil-sekme-buton");
    const profilMesajKutusu = document.getElementById("profil-mesaj");

    const profilBilgiFormu = document.getElementById("profil-bilgi-formu");
    const profilSifreFormu = document.getElementById("profil-sifre-formu");
    const profilAdInput = document.getElementById("profil-ad");
    const profilEpostaInput = document.getElementById("profil-eposta");
    const profilTelefonInput = document.getElementById("profil-telefon");
    const profilDogumInput = document.getElementById("profil-dogum");
    const profilSehirInput = document.getElementById("profil-sehir");
    const profilKaydetButon = document.getElementById("profil-kaydet-buton");

    const profilMevcutSifreInput = document.getElementById("profil-mevcut-sifre");
    const profilYeniSifreInput = document.getElementById("profil-yeni-sifre");
    const profilYeniSifreTekrarInput = document.getElementById("profil-yeni-sifre-tekrar");
    const profilSifreButon = document.getElementById("profil-sifre-buton");

    function profilMesajGoster(metin, tur) {
        if (!profilMesajKutusu) return;
        profilMesajKutusu.textContent = metin;
        profilMesajKutusu.className = `auth-mesaj ${tur}`;
    }

    function profilMesajTemizle() {
        if (!profilMesajKutusu) return;
        profilMesajKutusu.textContent = "";
        profilMesajKutusu.className = "auth-mesaj gizli";
    }

    function profilSekmeDegistir(hedefSekme) {
        profilMesajTemizle();
        profilSekmeButonlari.forEach((buton) => {
            const seciliMi = buton.dataset.profilSekme === hedefSekme;
            buton.classList.toggle("aktif", seciliMi);
            buton.setAttribute("aria-selected", seciliMi ? "true" : "false");
        });

        if (profilBilgiFormu && profilSifreFormu) {
            profilBilgiFormu.classList.toggle("gizli", hedefSekme !== "bilgiler");
            profilSifreFormu.classList.toggle("gizli", hedefSekme !== "sifre");
        }
    }

    function profilFormunuDoldur(kullanici) {
        if (!kullanici) return;
        if (profilAdInput) profilAdInput.value = kullanici.name || "";
        if (profilEpostaInput) profilEpostaInput.value = kullanici.email || "";
        if (profilTelefonInput) profilTelefonInput.value = kullanici.phone || "";
        if (profilDogumInput) profilDogumInput.value = kullanici.birth_date || "";
        if (profilSehirInput) profilSehirInput.value = kullanici.city || "";
    }

    // "Merhaba, ..." butonuna basınca profil modalını aç ve güncel veriyi sunucudan çek
    async function profilModalAc() {
        const aktif = aktifKullaniciyiGetir();
        if (!aktif || !profilModal) return;

        profilSekmeDegistir("bilgiler");
        profilFormunuDoldur(aktif);
        profilModal.classList.remove("gizli");

        // Sunucudan (PostgreSQL / users.json) en güncel profil bilgilerini tazele
        try {
            const yanit = await fetch(AUTH_API_URL, {
                method: "POST",
                credentials: "include",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ action: "get_profile", email: aktif.email })
            });
            const sonuc = await yanit.json();
            if (yanit.ok && sonuc.ok && sonuc.user) {
                aktifKullaniciyiKaydet(sonuc.user);
                profilFormunuDoldur(sonuc.user);
                navbarOturumGuncelle();
            }
        } catch {
            // Sunucuya ulaşılamazsa mevcut kayıtlı verilerle form açık kalır
        }
    }

    function profilModalKapat() {
        if (!profilModal) return;
        profilModal.classList.add("gizli");
        if (profilSifreFormu) profilSifreFormu.reset();
        profilMesajTemizle();
    }

    if (profilAcButon) {
        profilAcButon.addEventListener("click", profilModalAc);
    }

    if (profilModalKapatButon) {
        profilModalKapatButon.addEventListener("click", profilModalKapat);
    }

    if (profilModal) {
        profilModal.addEventListener("click", (event) => {
            if (event.target === profilModal) {
                profilModalKapat();
            }
        });
    }

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && profilModal && !profilModal.classList.contains("gizli")) {
            profilModalKapat();
        }
    });

    profilSekmeButonlari.forEach((buton) => {
        buton.addEventListener("click", () => {
            profilSekmeDegistir(buton.dataset.profilSekme);
        });
    });

    // Profil Bilgilerini Güncelleme Formu (Ad Soyad, Telefon, Doğum Tarihi, Şehir)
    if (profilBilgiFormu) {
        profilBilgiFormu.addEventListener("submit", async (event) => {
            event.preventDefault();

            const aktif = aktifKullaniciyiGetir();
            if (!aktif) return;

            const adSoyad = profilAdInput.value.trim();
            const telefon = profilTelefonInput.value.trim();
            const dogumTarihi = profilDogumInput.value;
            const sehir = profilSehirInput.value.trim();

            if (!adSoyad) {
                profilMesajGoster("Ad Soyad alanı boş bırakılamaz.", "hata");
                return;
            }

            if (profilKaydetButon) {
                profilKaydetButon.disabled = true;
                profilKaydetButon.textContent = "Kaydediliyor...";
            }

            try {
                const yanit = await fetch(AUTH_API_URL, {
                    method: "POST",
                    credentials: "include",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        action: "update_profile",
                        email: aktif.email,
                        name: adSoyad,
                        phone: telefon,
                        birth_date: dogumTarihi,
                        city: sehir
                    })
                });

                const sonuc = await yanit.json();
                if (!yanit.ok || !sonuc.ok) {
                    profilMesajGoster(sonuc.message || "Profil güncellenemedi.", "hata");
                    return;
                }

                // Navbar selamlamasını ve tarayıcı oturumunu anında güncelle
                aktifKullaniciyiKaydet(sonuc.user);
                navbarOturumGuncelle();
                profilMesajGoster(sonuc.message || "Profil bilgileriniz güncellendi.", "basari");
            } catch {
                profilMesajGoster("Sunucuya bağlanılamadı. Docker PHP sunucusunun çalıştığından emin olun.", "hata");
            } finally {
                if (profilKaydetButon) {
                    profilKaydetButon.disabled = false;
                    profilKaydetButon.textContent = "Değişiklikleri Kaydet";
                }
            }
        });
    }

    // Şifre Değiştirme Formu
    if (profilSifreFormu) {
        profilSifreFormu.addEventListener("submit", async (event) => {
            event.preventDefault();

            const aktif = aktifKullaniciyiGetir();
            if (!aktif) return;

            const mevcutSifre = profilMevcutSifreInput.value;
            const yeniSifre = profilYeniSifreInput.value;
            const yeniSifreTekrar = profilYeniSifreTekrarInput.value;

            if (!mevcutSifre || !yeniSifre || !yeniSifreTekrar) {
                profilMesajGoster("Lütfen tüm şifre alanlarını doldurun.", "hata");
                return;
            }

            if (yeniSifre.length < 6) {
                profilMesajGoster("Yeni şifre en az 6 karakter olmalıdır.", "hata");
                return;
            }

            if (yeniSifre !== yeniSifreTekrar) {
                profilMesajGoster("Yeni şifreler birbiriyle eşleşmiyor.", "hata");
                return;
            }

            if (profilSifreButon) {
                profilSifreButon.disabled = true;
                profilSifreButon.textContent = "Güncelleniyor...";
            }

            try {
                const yanit = await fetch(AUTH_API_URL, {
                    method: "POST",
                    credentials: "include",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        action: "change_password",
                        email: aktif.email,
                        current_password: mevcutSifre,
                        new_password: yeniSifre,
                        new_password_confirm: yeniSifreTekrar
                    })
                });

                const sonuc = await yanit.json();
                if (!yanit.ok || !sonuc.ok) {
                    profilMesajGoster(sonuc.message || "Şifre güncellenemedi.", "hata");
                    return;
                }

                profilSifreFormu.reset();
                profilMesajGoster(sonuc.message || "Şifreniz başarıyla güncellendi.", "basari");
            } catch {
                profilMesajGoster("Sunucuya bağlanılamadı. Docker PHP sunucusunun çalıştığından emin olun.", "hata");
            } finally {
                if (profilSifreButon) {
                    profilSifreButon.disabled = false;
                    profilSifreButon.textContent = "Şifreyi Güncelle";
                }
            }
        });
    }

    // Sayfa açıldığında mevcut oturumu kontrol et
    navbarOturumGuncelle();

    // =================================================================
    // HAVALİMANI HİZMET KARTLARI BİLGİ MODALLARI (4 KART ORTAK YÖNETİM)
    // =================================================================

    // Bir hizmet kartını kendi sekmeli bilgi modalına bağlayan ortak fonksiyon
    function hizmetModaliBagla(kartId, modalId) {
        const kart = document.getElementById(kartId);
        const modal = document.getElementById(modalId);
        if (!kart || !modal) return;

        const kapatButonu = modal.querySelector(".modal-kapat");
        const sekmeButonlari = modal.querySelectorAll(".hizmet-sekme-buton");
        const paneller = modal.querySelectorAll(".hizmet-panel");

        // Modal içindeki sekmeler arasında geçiş yapar
        function sekmeSec(hedefPanelId) {
            sekmeButonlari.forEach((buton) => {
                const seciliMi = buton.dataset.hedefPanel === hedefPanelId;
                buton.classList.toggle("aktif", seciliMi);
                buton.setAttribute("aria-selected", seciliMi ? "true" : "false");
            });

            paneller.forEach((panel) => {
                panel.classList.toggle("gizli", panel.id !== hedefPanelId);
            });
        }

        // Modalı ilk sekme aktif olacak şekilde açar
        function modalAc() {
            if (sekmeButonlari.length > 0) {
                sekmeSec(sekmeButonlari[0].dataset.hedefPanel);
            }
            modal.classList.remove("gizli");
        }

        // Modalı kapatır
        function modalKapat() {
            modal.classList.add("gizli");
        }

        // Karta tıklayınca veya klavyeden Enter/Space basınca aç
        kart.addEventListener("click", modalAc);
        kart.addEventListener("keydown", (event) => {
            if (event.key === "Enter" || event.key === " ") {
                event.preventDefault();
                modalAc();
            }
        });

        // Kapatma (X) butonu, karartılmış dış alan ve ESC tuşuyla kapat
        if (kapatButonu) {
            kapatButonu.addEventListener("click", modalKapat);
        }

        modal.addEventListener("click", (event) => {
            if (event.target === modal) {
                modalKapat();
            }
        });

        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape" && !modal.classList.contains("gizli")) {
                modalKapat();
            }
        });

        // Sekme butonlarına tıklama olayını bağla
        sekmeButonlari.forEach((buton) => {
            buton.addEventListener("click", () => {
                sekmeSec(buton.dataset.hedefPanel);
            });
        });
    }

    // 4 hizmet kartının tamamını ilgili bilgi modallarına bağla
    hizmetModaliBagla("ulasim", "ulasim-modal");
    hizmetModaliBagla("yeme-icme-kart", "yeme-icme-modal");
    hizmetModaliBagla("yolcu-hizmetleri-kart", "yolcu-hizmetleri-modal");
    hizmetModaliBagla("iletisim-danisma-kart", "iletisim-danisma-modal");
});
