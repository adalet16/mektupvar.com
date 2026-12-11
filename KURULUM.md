# mektupvar.com kurulum rehberi

PHP 8.1+ ve MySQL ile çalışır. Ek kütüphane gerekmez, standart bir cPanel hostingde çalışır.

## 1. Dosyaları yükleme

1. cPanel > **Dosya Yöneticisi** > `public_html` klasörünü açın.
2. Bu zip'i yükleyip **Ayıkla** deyin. `index.php` dosyası doğrudan `public_html` içinde olmalı.
3. `storage` klasörüne yazma izni verin (755 genelde yeterli).

## 2. Veritabanı

1. cPanel > **MySQL Veritabanları** bölümünden bir veritabanı ve bir kullanıcı oluşturun.
2. Kullanıcıyı veritabanına **TÜM YETKİLER** ile ekleyin.

## 3. Kurulum sihirbazı

1. Tarayıcıda `https://mektupvar.com/install.php` adresini açın.
2. Veritabanı bilgilerini ve admin hesabınızı girin.
3. Kurulum bitince **install.php dosyasını silin.**

Admin paneli: `https://mektupvar.com/admin`

> `config.php` içindeki `app_key` değerini **kurulumdan sonra asla değiştirmeyin.** Kimlik numaraları bu anahtarla şifreleniyor. Değişirse kayıtlı kimlikler okunamaz. Bu dosyanın yedeğini güvenli bir yerde saklayın.

## 4. SSL

cPanel > **SSL/TLS Status** bölümünden ücretsiz SSL'i (AutoSSL) açın. Site HTTP'den HTTPS'e kendiliğinden yönlenir.

## 5. Canlıya geçmeden önce (Admin > Ayarlar)

| Ne | Nerede |
|---|---|
| Fiyatları kontrol edin | Ayarlar > Fiyatlar |
| SMS sağlayıcıyı **Netgsm** yapın, bilgileri girin | Ayarlar > SMS ve kimlik |
| NVİ kimlik doğrulaması açık olsun | Ayarlar > SMS ve kimlik |
| Havale/EFT açacaksanız IBAN girin | Ayarlar > Ödeme yöntemleri |
| **Test ödemesini kapatın** | Ayarlar > Ödeme yöntemleri |
| Yasal metinleri doldurun (hukukçuya kontrol ettirin) | Ayarlar > Yasal metinler |
| İletişim bilgileri | Ayarlar > Genel |

Test modu açıkken admin panelinin üstünde sarı bir uyarı görünür.

## 6. Ödeme firması onaylanınca

**PayTR**
1. PayTR panelinden Mağaza No, Mağaza Parola ve Mağaza Gizli Anahtar'ı alın.
2. Admin > Ayarlar > Ödeme yöntemleri > PayTR alanına girin, kutuyu işaretleyin.
3. PayTR panelinde **Bildirim URL** olarak şunu yazın: `https://mektupvar.com/odeme/paytr-bildirim`
4. Önce "Test modu = 1" ile deneyin, sorun yoksa 0 yapın.

**iyzico**
1. iyzico panelinden API Anahtarı ve Güvenlik Anahtarı'nı alın.
2. Admin > Ayarlar > Ödeme yöntemleri > iyzico alanına girin, kutuyu işaretleyin.
3. Önce "Sandbox = 1" ile sandbox anahtarlarıyla deneyin, sonra 0 yapıp canlı anahtarları girin.

İkisini birden açarsanız kullanıcı birini seçer. Başka bir firma eklemek için `inc/payment/` klasörüne yeni bir sınıf yazmanız yeterli.

## 7. Günlük iş akışı

1. **Mektuplar > Kontrol bekleyen**: ödemesi yapılan mektupları okuyun. Telefon numarası, IBAN, bağlantı ve listedeki kelimeler sarıyla işaretlenir. Onaylayın ya da nedenini yazıp reddedin (kullanıcıya SMS gider).
2. **Mektuplar > Yazdırılacak**: seçip toplu yazdırın. Her mektup için mektup sayfası, fotoğraf sayfası ve zarf etiketi çıkar. Sonra "Basıldı" olarak işaretleyin.
3. **Mektuplar > Basıldı**: PTT barkodunu girip "Postaya verildi" deyin. Kullanıcıya takip numarası SMS ile gider.
4. **Kullanıcılar > Kimlik onayı bekleyen**: yabancı uyruklu üyelerin pasaport fotoğrafını kontrol edip onaylayın.
5. **Ödemeler > Havale bekleyen**: hesabınıza gelen havaleyi onaylayın.
6. **Ödemeler > İade edilecek**: reddedilen mektupların parasını iade edip işaretleyin.

## 8. Kimlik doğrulama nasıl çalışıyor

- T.C. vatandaşları: ad, soyad, doğum yılı ve T.C. Kimlik No, Nüfus Müdürlüğü'nün ücretsiz servisiyle (NVİ KPSPublic) eşleştirilir. Eşleşirse hesap hemen onaylanır, eşleşmezse kayıt yapılmaz. Servise ulaşılamazsa üye admin onayına düşer.
- Yabancılar: pasaport no ve fotoğrafı yüklenir, admin onaylar.
- Herkes telefonuna gelen SMS koduyla telefonunu doğrular.
- Kimlik numaraları veritabanında şifreli saklanır. Admin panelinde bir kimlik numarasını açıkça görmek için neden yazmak gerekir ve bu işlem kayda geçer.

## 9. Klasörler

```
index.php          site yönlendirici
admin/             admin paneli
inc/               uygulama kodu (dışarıdan erişilemez)
inc/payment/       ödeme firmaları (Test, Havale, PayTR, iyzico)
lang/              tr.php, en.php, ar.php — tüm site metinleri buradan değişir
views/             sayfa şablonları
assets/            CSS, JS, görseller, yazı tipi
storage/uploads/   fotoğraflar ve kimlik belgeleri (dışarıdan erişilemez)
storage/logs/      hata, SMS ve ödeme kayıtları
```

## 10. Yedekleme

cPanel > **Yedekleme** ile haftalık olarak veritabanını ve `storage` klasörünü yedekleyin. `config.php` dosyasını da ayrıca saklayın.

## Mobil uygulama

Uygulama aşamasında aynı veritabanını ve iş kurallarını kullanacak bir JSON API (`/api/...`) eklenecek. Kayıt, doğrulama, mektup ve ödeme mantığı `inc/` altında ayrı fonksiyonlar halinde olduğu için API bunları yeniden kullanabilir.
