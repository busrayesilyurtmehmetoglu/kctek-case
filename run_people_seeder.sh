#!/bin/bash

echo "10 Milyon Kişi Kaydı Oluşturma Başlatılıyor..."
echo "=================================================="

# Veritabanının hazır olup olmadığını kontrol et
echo "Veritabanı bağlantısı kontrol ediliyor..."
php artisan migrate:status

# Mevcut kişi verilerini temizle (opsiyonel)
echo "Mevcut kişi verileri temizleniyor..."
# php artisan tinker --execute="App\Models\People::truncate();"

# Seeder'ı çalıştır
echo "10 milyon kayıt için PeopleSeeder çalıştırılıyor..."
echo "Bu işlem sisteminize bağlı olarak birkaç saat sürebilir..."
echo "Yeterli disk alanı ve bellek olduğundan emin olun!"

# Artırılmış bellek limiti ile çalıştır
php -d memory_limit=2G artisan db:seed --class=PeopleSeeder

echo "Seeder tamamlandı!"