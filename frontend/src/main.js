import './style.css';

// =====================================================================
// ÖRNEK UÇUŞ VERİLERİ (GİDEN VE GELEN YOLCU)
// =====================================================================

// Ercan Havalimanı'ndan kalkacak (Giden Yolcu) örnek uçuşlar
const gidenUcuslar = [
    { flightNo: "TK961", airline: "Turkish Airlines", city: "Istanbul (IST)", time: "18:00", status: "Zamanında" },
    { flightNo: "PC1853", airline: "Pegasus", city: "Izmir (ADB)", time: "18:30", status: "Gecikmeli" },
    { flightNo: "VF123", airline: "AJet", city: "Ankara (ESB)", time: "19:15", status: "Zamanında" },
    { flightNo: "PC1900", airline: "Pegasus", city: "Istanbul (SAW)", time: "20:00", status: "İptal" },
    { flightNo: "TK963", airline: "Turkish Airlines", city: "Istanbul (IST)", time: "20:45", status: "Kapı Kapandı" }
];

// Ercan Havalimanı'na inecek (Gelen Yolcu) örnek uçuşlar
const gelenUcuslar = [
    { flightNo: "TK960", airline: "Turkish Airlines", city: "Istanbul (IST)", time: "17:20", status: "Zamanında" },
    { flightNo: "PC1852", airline: "Pegasus", city: "Izmir (ADB)", time: "17:55", status: "Gecikmeli" },
    { flightNo: "VF204", airline: "AJet", city: "Ankara (ESB)", time: "18:40", status: "Zamanında" },
    { flightNo: "XQ710", airline: "SunExpress", city: "Antalya (AYT)", time: "19:10", status: "Kapı Kapandı" },
    { flightNo: "PC1924", airline: "Pegasus", city: "Adana (COV)", time: "20:15", status: "İptal" }
];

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

            tr.innerHTML = `
                <td class="ucus-no">${ucus.flightNo}</td>
                <td>${ucus.airline}</td>
                <td>${ucus.city}</td>
                <td>${ucus.time}</td>
                <td><span class="durum-rozeti ${rozetSinifi}">${ucus.status}</span></td>
            `;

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

    // Sayfa ilk açıldığında Giden Yolcu listesini ekrana bas
    tabloGuncelle();
});
