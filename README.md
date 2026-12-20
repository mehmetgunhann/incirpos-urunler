# İncirPos Ürünleri

[![İndir — cPanel paketi (zip)](https://img.shields.io/badge/%E2%AC%87%20%C4%B0ND%C4%B0R-incirpos--urunler--v1.zip-9E1B32?style=for-the-badge)](https://github.com/mehmetgunhann/incirpos-urunler/releases/latest/download/incirpos-urunler-v1.zip)

**👉 [Tek tıkla indir: incirpos-urunler-v1.zip](https://github.com/mehmetgunhann/incirpos-urunler/releases/latest/download/incirpos-urunler-v1.zip)** — cPanel'e yükleyip ayıklayın, alan adınızı açın, kurulum sihirbazı başlasın.

İşletmeler için **12 web uygulamasını tek pakette** toplayan, ücretsiz ve açık kaynak PHP/MySQL sistemi.
Kurulum sihirbazında hangi uygulamaları istediğinizi seçersiniz; **yalnızca seçtikleriniz kurulur**. Diğerlerini sonradan panelden tek tıkla ekleyebilirsiniz.

🔗 https://incirpos.com

## Uygulamalar

| Uygulama | Panel | Müşteriye açık sayfa |
|---|---|---|
| **Rezervasyon** | Günlük liste, onay/geldi/gelmedi, çoklu şube, alanlar, kapasite | `/rezervasyon` |
| **QR Menü** | Kategori, ürün, görsel, alerjen, TR/EN, QR kodlar, ziyaret raporu | `/menu` |
| **Kasa** | Dokunmatik satış ekranı, nakit/kart/karma, fiş, kasa hareketleri, gün sonu (Z) | — |
| **Geri Bildirim** | Yıldızlı anket, düşük puan alarmı, Google yorum yönlendirme, rapor | `/geri-bildirim` |
| **Talep (İş Takibi)** | Pano (kanban), departman, sorumlu, öncelik, termin, yorumlar | `/talep` |
| **Personel Puantaj** | PIN'li giriş-çıkış kiosku, izin/rapor, aylık puantaj, maaş kesintisi, Excel | `/puantaj` |
| **Paket Servis & Kurye** | Canlı ekran, bölge ücreti, kurye atama, kurye raporu/hakediş | `/siparis-takip`, `/kurye` |
| **Sadakat & Puan** | Telefonla üyelik, puan kazan/harca, Bronz/Gümüş/Altın, ödüller | `/puan` |
| **Pansiyon** | Doluluk takvimi, giriş-çıkış, kat hizmetleri, online talep, çakışma kontrolü | `/pansiyon` |
| **Hamam & Sauna** | Süre sayaçlı canlı salon, dolaplar, tellak/natır primi, gün sonu | — |
| **Fırın Hızlı Satış & Maliyet** | Barkodlu satış, hammadde + reçeteden birim maliyet, marj, önerilen fiyat | — |
| **Manav Hızlı Satış & Maliyet** | Tartılı (kg) satış, hal alımları, fire % ve gider payıyla gerçek maliyet | — |

Ortak özellikler: kullanıcılar ve uygulama bazlı yetki, SMTP e-posta (rapor ve bildirimler), her listede arama/filtre ve Excel (CSV) dışa aktarım, mobil uyumlu tasarım.

## Gereksinimler

- PHP 7.4 veya üzeri (8.x önerilir): `pdo_mysql`, `mbstring`, `openssl`, `json`
- MySQL 5.7+ / MariaDB 10.3+
- Apache + `mod_rewrite` (cPanel'de standart)

## cPanel'e kurulum

1. **cPanel > MySQL Veritabanları**: bir veritabanı ve kullanıcı oluşturun, kullanıcıya *TÜM YETKİLER*i verin.
2. **cPanel > E-posta Hesapları**: bildirim gönderecek bir adres oluşturun (ör. `bildirim@alanadiniz.com`). "Posta İstemcisini Yapılandır" ekranındaki SMTP sunucusu ve portu not edin.
3. **Dosya Yöneticisi**: `incirpos-urunler-v1.zip` dosyasını `public_html` (veya bir alt klasör) içine yükleyip **Ayıkla (Extract)** deyin.
4. Tarayıcıda alan adınızı açın → kurulum sihirbazı başlar:
   1. Sunucu gereksinimleri kontrolü
   2. İşletme adı ve **alan adı**
   3. **MySQL** bilgileri (bağlantı anında test edilir)
   4. **SMTP** bilgileri (isteğe bağlı test e-postası)
   5. **Uygulama seçimi** — bir veya birden fazla (+ isterseniz örnek veri)
   6. Yönetici hesabı
5. Kurulum bitince `/giris` adresinden panele girin. Güvenlik için `install.php` dosyasını silebilirsiniz (kurulum kilidi zaten etkindir).

> Alt klasöre kurduysanız ve adresler 404 veriyorsa `.htaccess` içindeki `RewriteBase` satırının başındaki `#` işaretini kaldırıp klasör adını yazın.

## Sonradan değişiklik

- Alan adı / veritabanı: `config/config.php`
- İşletme bilgileri, logo, SMTP, uygulama ayarları: **Panel > Ayarlar**
- Uygulama ekle/kaldır: **Panel > Uygulamalar** (kaldırmak verileri silmez)
- Yeniden kurulum: `config/installed.lock` dosyasını silin

## Klasör yapısı

```
index.php        Ön denetleyici (tüm istekler)
install.php      Kurulum sihirbazı
core/            Çekirdek: veritabanı, oturum, SMTP, CRUD ve POS motorları
apps/<uygulama>/ app.php (tanım) · pages/ (panel) · public/ (müşteri sayfaları)
assets/          CSS, JS, logo
config/          Kurulumda oluşturulan ayar dosyası (web'den erişilemez)
uploads/         Yüklenen görseller (PHP çalıştırılamaz)
```

Yeni bir uygulama eklemek için `apps/` altına `app.php` içeren bir klasör açmanız yeterli; tablolar alan tanımlarından otomatik oluşturulur.

## Lisans

MIT — ücretsiz kullanın, değiştirin, dağıtın. © Gunhan Consulting / DAD Global
