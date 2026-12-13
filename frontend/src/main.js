import './style.css';

// =====================================================================
// VARSAYILAN (YEDEK / FALLBACK) UÇUŞ VERİLERİ VE PHP API ADRESİ
// PHP sunucusu çalışmıyorsa sayfa boş kalmaz, bu örnek veriler gösterilir.
// =====================================================================

// Docker/PHP sunucusu adresi: Vite geliştirme portundaysak localhost:8080 kullanılır
const PHP_SUNUCU_URL = window.location.port === "4141" ? "http://localhost:8080" : "";
const UCUS_API_URL = `${PHP_SUNUCU_URL}/api/flights.php`;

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
// KULLANICI OTURUMU VE LOCALSTORAGE YARDIMCI FONKSİYONLARI
// Not: İleride backend API bağlandığında bu localStorage kısmı fetch
// isteğiyle değiştirilebilir.
// =====================================================================

const KULLANICILAR_ANAHTAR = "ecn_users";
const AKTIF_KULLANICI_ANAHTAR = "ecn_current_user";

// Sunumda hızlı test için ilk açılışta eklenecek örnek yolcu hesabı
const DEMO_KULLANICI = {
    name: "Ahmet Yılmaz",
    email: "yolcu@ecn.com",
    password: "123456"
};

// localStorage'daki kayıtlı kullanıcı listesini okur
function kullanicilariGetir() {
    try {
        const kayitliVeri = localStorage.getItem(KULLANICILAR_ANAHTAR);
        return kayitliVeri ? JSON.parse(kayitliVeri) : [];
    } catch {
        return [];
    }
}

// Kullanıcı listesini JSON formatında localStorage'a kaydeder
function kullanicilariKaydet(liste) {
    localStorage.setItem(KULLANICILAR_ANAHTAR, JSON.stringify(liste));
}

// Kayıt listesi boşsa sunumda kolay test edilebilmesi için 1 adet demo hesap ekler
function demoHesapHazirla() {
    const kullanicilar = kullanicilariGetir();
    if (kullanicilar.length === 0) {
        kullanicilariKaydet([DEMO_KULLANICI]);
    }
}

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
    const oturumVerisi = { name: kullanici.name, email: kullanici.email };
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

    // PHP API (api/flights.php) üzerinden güncel uçuşları çeker; ulaşamazsa yedek veriyi korur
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
        adminPaneliLink.href = "/admin_login.php";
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
    }

    // Auth modalını açar
    function modalAc() {
        if (!authModal) return;
        authSekmeDegistir("giris");
        authModal.classList.remove("gizli");
    }

    // Auth modalını kapatır ve mesajları sıfırlar
    function modalKapat() {
        if (!authModal) return;
        authModal.classList.add("gizli");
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

    // Giriş Yap formu doğrulama ve oturum açma işlemi
    // Not: İleride backend API bağlandığında bu kontrol fetch() ile yapılabilir.
    if (girisFormu) {
        girisFormu.addEventListener("submit", (event) => {
            event.preventDefault();

            const eposta = girisEpostaInput.value.trim().toLowerCase();
            const sifre = girisSifreInput.value;

            if (!eposta || !sifre) {
                authMesajGoster("Lütfen e-posta ve şifre alanlarını doldurun.", "hata");
                return;
            }

            const kullanicilar = kullanicilariGetir();
            const eslesenKullanici = kullanicilar.find(
                (k) => k.email.toLowerCase() === eposta && k.password === sifre
            );

            if (!eslesenKullanici) {
                authMesajGoster("E-posta veya şifre hatalı.", "hata");
                return;
            }

            // Oturumu localStorage'a kaydet, Navbar'ı güncelle ve modalı kapat
            aktifKullaniciyiKaydet(eslesenKullanici);
            girisFormu.reset();
            girisSifreInput.type = "password";
            if (sifreGosterButon) sifreGosterButon.classList.remove("gorunur");
            navbarOturumGuncelle();
            modalKapat();
        });
    }

    // Kayıt Ol formu doğrulama ve yeni kullanıcı ekleme işlemi
    // Not: İleride backend API bağlandığında bu kayıt fetch() ile yapılabilir.
    if (kayitFormu) {
        kayitFormu.addEventListener("submit", (event) => {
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
                authMesajGoster("Lütfen geçerli bir e-posta adresi girin.", "hata");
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

            const kullanicilar = kullanicilariGetir();
            const zatenKayitliMi = kullanicilar.some((k) => k.email.toLowerCase() === eposta);

            if (zatenKayitliMi) {
                authMesajGoster("Bu e-posta adresi ile daha önce kayıt olunmuş.", "hata");
                return;
            }

            // Yeni kullanıcıyı localStorage listesine ekle
            kullanicilar.push({
                name: adSoyad,
                email: eposta,
                password: sifre
            });
            kullanicilariKaydet(kullanicilar);

            // Formu temizle, Giriş Yap sekmesine geç ve başarı mesajı göster
            kayitFormu.reset();
            if (girisEpostaInput) girisEpostaInput.value = eposta;
            authSekmeDegistir("giris", true);
            authMesajGoster("Kayıt başarılı! Şimdi hesabınızla giriş yapabilirsiniz.", "basari");
        });
    }

    // "Çıkış Yap" butonuna basıldığında aktif oturumu kapat
    if (cikisButon) {
        cikisButon.addEventListener("click", () => {
            oturumuTemizle();
            navbarOturumGuncelle();
        });
    }

    // Sayfa açıldığında demo hesabı hazırla ve mevcut oturumu kontrol et
    demoHesapHazirla();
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
