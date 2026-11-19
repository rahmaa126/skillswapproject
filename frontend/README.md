# SkillSwap Web Frontend

Direktori ini disiapkan untuk antarmuka web mandiri (*Decoupled Frontend / SPA*) jika di masa depan arsitektur web dipisahkan dari backend (misalnya menggunakan Next.js, Nuxt, atau React SPA).

## Status Arsitektur Saat Ini

Saat ini, antarmuka web platform SkillSwap menggunakan **Laravel Blade Template Engine** yang terintegrasi langsung di dalam folder `backend/`:
- **Template Blade View:** `backend/resources/views/`
  - `user/`: Dashboard, Chat, Video Call, Duel Battle, Profil, dsb.
  - `admin/`: Panel manajemen data master, laporan, dan transaksi.
  - `auth/`: Halaman login, register, dan verifikasi.
- **Aset & Bundling:** `backend/resources/css/`, `backend/resources/js/`, dan `backend/vite.config.js`.
- **Public Assets & Uploads:** `backend/public/`.

## Panduan Menjalankan Web

Untuk menjalankan aplikasi web saat ini, jalankan server Laravel dari folder `backend/`:
```bash
cd backend
php artisan serve --host=0.0.0.0 --port=8000
```
Buka browser pada: `http://localhost:8000` atau `http://192.168.1.10:8000`.

