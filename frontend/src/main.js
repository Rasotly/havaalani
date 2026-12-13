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

// Hero rozetindeki canlı yerel saati her saniye günceller
function canliSaatBaslat(saatElemani) {
    if (!saatElemani) return;

    function saatiYaz() {
        const simdi = new Date();
        saatElemani.textContent = simdi.toLocaleTimeString("tr-TR", {
            hour: "2-digit",
            minute: "2-digit",
            second: "2-digit"
        });
    }

    // Sayfa açılır açılmaz saati göster, ardından her 1 saniyede bir güncelle
    saatiYaz();
    setInterval(saatiYaz, 1000);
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
    const canliSaatElemani = document.getElementById("canli-saat");

    // Hero rozetindeki canlı yerel saati başlat
    canliSaatBaslat(canliSaatElemani);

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
