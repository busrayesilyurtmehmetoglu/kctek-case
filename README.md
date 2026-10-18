# People Management System

Modern bir kişi yönetim sistemi. Laravel backend API ve React frontend ile geliştirilmiş, kullanıcı dostu arayüz ve güçlü backend altyapısına sahip.

## Özellikler

### Backend (Laravel)
- **RESTful API** - Modern API tasarımı
- **JWT Authentication** - Güvenli kimlik doğrulama
- **Two-Factor Authentication** - 2FA desteği
- **Role-Based Access Control** - Rol tabanlı yetkilendirme
- **Caching System** - Redis/Memcached desteği
- **Database Optimization** - Performans odaklı veritabanı tasarımı
- **API Rate Limiting** - API kullanım sınırlaması
- **Comprehensive Logging** - Detaylı log sistemi
- **Artisan Commands** - Veritabanı yönetimi komutları

### Frontend (React)
- **Modern UI/UX** - AdminLTE tabanlı arayüz
- **Responsive Design** - Mobil uyumlu tasarım
- **Redux State Management** - Merkezi durum yönetimi
- **Real-time Updates** - Gerçek zamanlı veri güncellemeleri
- **Advanced Filtering** - Gelişmiş filtreleme ve arama
- **Pagination** - Sayfalama sistemi
- **Data Masking** - Hassas veri maskeleme (TC Kimlik)
- **Form Validation** - Kapsamlı form doğrulama

## Gereksinimler

### Sistem Gereksinimleri
- **PHP** >= 8.1
- **Composer** >= 2.0
- **Node.js** >= 16.0
- **npm** >= 8.0
- **MySQL/PostgreSQL** >= 8.0 
- **Redis** (opsiyonel, cache için)

### PHP Extensions
```bash
php-bcmath
php-curl
php-json
php-mbstring
php-mysql
php-xml
php-zip
```

## Kurulum

### 1. Projeyi Klonlayın
```bash
git clone https://github.com/busrayesilyurtmehmetoglu/firma3-test-case.git
cd firma3-test-case
```

### 2. Backend Kurulumu

#### Composer Dependencies
```bash
composer install
```

#### Environment Dosyası
```bash
cp .env.example .env
php artisan key:generate
```

#### Veritabanı Konfigürasyonu
`.env` dosyasında veritabanı ayarlarını yapılandırın:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=people_management
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

#### Veritabanı Migration ve Seeding
```bash
php artisan migrate
php artisan db:seed
```

#### Storage Link
```bash
php artisan storage:link
```

### 3. Frontend Kurulumu

#### Dependencies
```bash
cd qulak-frontend
npm install
```

#### Environment Dosyası
```bash
cp .env.example .env
```

Frontend `.env` dosyasında API URL'ini ayarlayın:
```env
REACT_APP_API_URL=http://localhost:8000/api/v1
```

##  Çalıştırma

### Backend Server
```bash
# Ana dizinde
php artisan serve --host=0.0.0.0 --port=8000
```

### Frontend Development Server
```bash
# qulak-frontend dizininde
npm start
```

### Production Build
```bash
# qulak-frontend dizininde
npm run build
```

## Veritabanı Yönetimi

### Test Verisi Oluşturma
```bash
# 10 milyon kayıt oluşturma (büyük veri seti)
./run_people_seeder.sh

# Veya manuel olarak
php artisan db:seed --class=PeopleSeeder
```

### Cache Yönetimi
```bash
# Cache temizleme
php artisan cache:clear

# Config cache
php artisan config:cache

# Route cache
php artisan route:cache
```

### Performance Test
```bash
# Cache performans testi
php artisan cache:performance-test

# API performans testi
php artisan performance:test
```

## Kimlik Doğrulama

### Varsayılan Kullanıcı
```
Email: admin@example.com
Password: password
```

### 2FA Kurulumu
1. Giriş yapın
2. Profil sayfasından 2FA'yı etkinleştirin
3. QR kodu telefonunuza tarayın
4. 6 haneli kodu girin

## API Endpoints

### Base URL
```
http://localhost:8000/api/v1
```

### Authentication
```
POST   /auth/login
POST   /auth/logout
POST   /auth/refresh
POST   /auth/2fa/verify
```

### People Management
```
GET    /people
POST   /people
GET    /people/{id}
PUT    /people/{id}
DELETE /people/{id}
GET    /people/recent
```

### Statistics
```
GET    /statistics/dashboard
GET    /statistics/people
```

### User Management
```
GET    /users
POST   /users
GET    /users/{id}
PUT    /users/{id}
DELETE /users/{id}
```

### Location Data
```
GET    /countries
GET    /cities
GET    /districts
```

##  Frontend Routes

### Ana Sayfalar
```
/                    - Dashboard
/login               - Giriş
/2fa                 - İki Faktörlü Doğrulama
/people              - Kişi Listesi
/people/new          - Yeni Kişi Ekleme
/people/{id}         - Kişi Detayı
/people/{id}/edit    - Kişi Düzenleme
/settings            - Ayarlar
/logs                - Sistem Logları
```

##  Test

### Backend Tests
```bash
# Tüm testleri çalıştır
php artisan test

# Belirli test sınıfı
php artisan test --filter=PeopleApiTest

# Coverage raporu
php artisan test --coverage
```

### Frontend Tests
```bash
cd qulak-frontend

# Tüm testleri çalıştır
npm test

# Coverage raporu
npm test -- --coverage

# E2E testleri
npm run test:e2e
```

##  Proje Yapısı

```
firma3-test-case/
├── app/
│   ├── Console/Commands/     # Artisan komutları
│   ├── Http/
│   │   ├── Controllers/Api/  # API controllers
│   │   ├── Middleware/       # Middleware'ler
│   │   └── Resources/        # API resources
│   ├── Mail/                 # Email templates
│   ├── Models/               # Eloquent models
│   ├── Providers/            # Service providers
│   └── Services/             # Business logic
├── database/
│   ├── migrations/           # Database migrations
│   ├── seeders/              # Database seeders
│   └── factories/            # Model factories
├── qulak-frontend/           # React frontend
│   ├── src/
│   │   ├── components/       # React components
│   │   ├── pages/            # Page components
│   │   ├── hooks/            # Custom hooks
│   │   ├── services/         # API services
│   │   ├── store/            # Redux store
│   │   └── utils/            # Utility functions
│   └── public/               # Static files
├── routes/
│   ├── api.php               # API routes
│   └── web.php               # Web routes
└── tests/                    # Test files
```

## Konfigürasyon

### Cache Konfigürasyonu
```php
// config/cache.php
'default' => env('CACHE_DRIVER', 'redis'),
'stores' => [
    'redis' => [
        'driver' => 'redis',
        'connection' => 'cache',
    ],
],
```

### JWT Konfigürasyonu
```php
// config/jwt.php
'secret' => env('JWT_SECRET'),
'ttl' => env('JWT_TTL', 60),
'refresh_ttl' => env('JWT_REFRESH_TTL', 20160),
```

### Permission Konfigürasyonu
```php
// config/permission.php
'models' => [
    'permission' => Spatie\Permission\Models\Permission::class,
    'role' => Spatie\Permission\Models\Role::class,
],
```

##  Performance

### Database Indexes
- `people` tablosu için performans indeksleri
- Composite indexes for filtering
- Full-text search indexes

### Caching Strategy
- API response caching
- Database query caching
- User session caching

### Frontend Optimization
- Code splitting
- Lazy loading
- Image optimization
- Bundle size optimization

##  Güvenlik

### API Security
- JWT token authentication
- Rate limiting
- CORS configuration
- Input validation
- SQL injection protection

### Frontend Security
- XSS protection
- CSRF protection
- Secure headers
- Content Security Policy

##  Logging

### Log Dosyaları
```
storage/logs/
├── laravel.log          # Genel loglar
├── api.log              # API istekleri
├── security.log         # Güvenlik olayları
└── performance.log      # Performans metrikleri
```

### Log Seviyeleri
- `emergency` - Sistem acil durumları
- `alert` - Kritik uyarılar
- `critical` - Kritik hatalar
- `error` - Genel hatalar
- `warning` - Uyarılar
- `notice` - Bildirimler
- `info` - Bilgi mesajları
- `debug` - Debug mesajları


