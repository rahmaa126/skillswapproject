# SkillSwap Monorepo

Platform pertukaran keahlian (Skill Swap) berbasis web dan mobile dengan sistem gamifikasi XP, duel kuis 1v1, dan latihan interaktif ala Duolingo.

## Struktur Arsitektur Terpisah (Backend, Frontend, Mobile)

```text
skillswapproject/
├── backend/                       # CORE SERVER (API & Logic Engine)
│   ├── app/                       # Controllers, Models, Mail, Middleware
│   │   ├── Http/Controllers/Api/  # REST API Controllers (Mobile & Sync)
│   │   └── Models/                # Eloquent Models (User, Skill, Swap, Battle, etc.)
│   ├── bootstrap/                 # Kernel app & middleware
│   ├── config/                    # Konfigurasi Laravel (App, Auth, View, Session)
│   │   └── view.php               # Konfigurasi View mengarah ke ../frontend/views
│   ├── database/                  # Migrations, Seeders, Factories
│   ├── public/                    # Web root, compiled assets, upload storage
│   ├── routes/                    # api.php (Mobile REST API), web.php
│   ├── storage/                   # Cache, logs, private storage
│   ├── tests/                     # PHPUnit Feature & Unit tests
│   ├── vendor/                    # Dependensi Composer
│   ├── .env                       # Environment variables backend
│   └── artisan                    # Laravel Artisan CLI
│
├── frontend/                      # WEB FRONTEND (UI & Views)
│   ├── assets/                    # Gambar statis, logo, ikon
│   │   └── images/                # logo-dark.png, logo-light.png, dll.
│   ├── css/                       # Style CSS web & Tailwind
│   │   └── app.css
│   ├── js/                        # Script frontend web
│   │   └── app.js
│   ├── views/                     # Template tampilan UI Web
│   │   ├── admin/                 # Panel admin (Master data, Laporan, Transaksi)
│   │   ├── auth/                  # Halaman login, register, dan verifikasi kode OTP
│   │   ├── components/            # Komponen UI modular
│   │   ├── emails/                # Template email verifikasi kode
│   │   ├── layouts/               # Layout utama admin & user
│   │   ├── partials/              # Notifikasi dropdown & widget
│   │   ├── user/                  # Dashboard, Chat, Video Call, Battle 1v1, Profile
│   │   ├── landing.blade.php      # Landing page publik
│   │   └── welcome.blade.php
│   └── README.md
│
├── mobile/                        # APLIKASI MOBILE (React Native / Expo SDK 58)
│   ├── android/                   # Android native project
│   ├── assets/                    # Ikon & splash screen mobile
│   ├── src/                       # Source code React Native
│   │   ├── config/api.js          # API Client & State Gateway (Sync ke Backend API)
│   │   └── screens/               # HomeScreen, SwapsScreen, BattleScreen, ExploreScreen, ProfileScreen
│   ├── App.js                     # Root component & stateful navigation
│   ├── app.json                   # Expo manifest configuration
│   └── package.json               # Dependensi React Native
│
├── run-backend.bat                # Shortcut runner root untuk menjalankan Backend
├── run-mobile.bat                 # Shortcut runner root untuk menjalankan Mobile App
├── skillswap_schema.sql           # Database schema dump
└── README.md                      # Dokumentasi proyek
```

---

## Panduan Menjalankan Aplikasi

### 1. Menjalankan Backend & Web
Dari root folder proyek, jalankan:
```cmd
run-backend.bat
```
Atau secara manual:
```bash
cd backend
php artisan serve --host=0.0.0.0 --port=8000
```
- **Web App (Frontend Views):** `http://localhost:8000` atau `http://192.168.1.4:8000`
- **REST API (Mobile Endpoint):** `http://192.168.1.4:8000/api/v1`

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
