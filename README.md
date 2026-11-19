# SkillSwap Monorepo

Platform pertukaran keahlian (Skill Swap) berbasis web dan mobile dengan sistem gamifikasi XP, duel kuis 1v1, dan latihan interaktif ala Duolingo.

## Struktur Arsitektur Monorepo

```text
skillswapproject/
├── backend/                       # Seluruh Core Laravel Application & Blade Web
│   ├── app/                       # Controllers, Models, Mail, Providers
│   ├── bootstrap/                 # Kernel app & middleware
│   ├── config/                    # Konfigurasi Laravel
│   ├── database/                  # Migrations, Seeders, Factories
│   ├── public/                    # Web root, compiled assets, upload storage
│   ├── resources/                 # Blade Views (Dashboard, Chat, Duel), CSS, JS
│   ├── routes/                    # web.php, api.php, console.php
│   ├── storage/                   # Cache, logs, private storage
│   ├── tests/                     # PHPUnit Feature & Unit tests
│   ├── vendor/                    # Dependensi Composer
│   ├── .env                       # Environment variables backend
│   ├── artisan                    # Laravel Artisan CLI
│   ├── composer.json              # Paket PHP
│   ├── package.json               # Bundling Vite web assets
│   ├── phpunit.xml                # Konfigurasi test suite
│   ├── run-backend.bat            # Script runner lokal backend
│   └── vite.config.js             # Vite config
│
├── frontend/                      # Placeholder untuk Decoupled Frontend (SPA)
│   └── README.md                  # Dokumentasi status integrasi Blade saat ini
│
├── mobile/                        # Aplikasi Mobile (React Native / Expo SDK 58)
│   ├── android/                   # Android native project
│   ├── assets/                    # Ikon & splash screen mobile
│   ├── node_modules/              # Dependensi npm mobile
│   ├── src/                       # Source code React Native
│   │   ├── config/api.js          # API Client & State Gateway
│   │   └── screens/               # Home, Chat/Swaps, Battle, Explore, Profile
│   ├── App.js                     # Root component & stateful navigation
│   ├── app.json                   # Expo manifest configuration
│   ├── package.json               # Dependensi React Native
│   └── run-mobile.bat             # Script runner lokal mobile
│
├── run-backend.bat                # Shortcut runner root untuk menjalankan Backend
├── run-mobile.bat                 # Shortcut runner root untuk menjalankan Mobile App
├── skillswap_schema.sql           # Database schema dump
└── README.md                      # Dokumentasi proyek
```

---

## Panduan Menjalankan Aplikasi

### 1. Menjalankan Backend (Laravel)
Dari root folder proyek, jalankan:
```cmd
run-backend.bat
```
Atau secara manual:
```bash
cd backend
php artisan serve --host=0.0.0.0 --port=8000
```
- **Web Dashboard:** `http://localhost:8000` atau `http://192.168.1.10:8000`
- **API Endpoint:** `http://192.168.1.10:8000/api/v1`

### 2. Menjalankan Mobile App (React Native Expo)
Dari root folder proyek, jalankan:
```cmd
run-mobile.bat
```
Atau secara manual:
```bash
cd mobile
npx expo start -c
```
Scan kode QR yang muncul di terminal menggunakan aplikasi **Expo Go** pada ponsel Android/iOS.
