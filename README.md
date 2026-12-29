# kutuphane-yonetim-sistemi
PHP ve MySQL tabanlı kitap, ödünç alma ve kullanıcı yönetim uygulaması.
# Kütüphane Yönetim Sistemi

PHP (PDO) ve MySQL (`arda_library.sql`) tabanlı kitap, ödünç alma ve kullanıcı yönetim uygulaması.

## Özellikler
- Üye kaydı, giriş/çıkış ve oturum kontrolü (`register.php`, `login.php`, `logout.php`, `includes/auth.php`)
- Kitap kataloğu, arama ve işlem kilitli (`FOR UPDATE`) ödünç alma (`books.php`)
- Kullanıcı ödünç ve iade takibi (`loans.php`)
- Kitap CRUD, kapak görseli yükleme ve gecikmiş ödünç listesi (`admin.php`)

## Kurulum
1. MySQL'de `arda_library` veritabanını oluşturup `arda_library.sql` dosyasını içe aktarın.
2. `config.php` içindeki veritabanı bağlantı ayarlarını kendi ortamınıza göre düzenleyin.
3. Projeyi yerel sunucuda (XAMPP / Laragon / PHP built-in server) çalıştırın.
