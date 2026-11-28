# SkillSwap Web Frontend

Direktori ini menampung seluruh berkas antarmuka pengguna (**Frontend**) untuk platform Web SkillSwap.

---

## Struktur Direktori Frontend

```text
frontend/
├── assets/                     # Berkas statis web (Logo, Gambar, Ikon)
│   └── images/                 # logo-dark.png, logo-light.png, dll.
├── css/                        # Berkas styling (Tailwind CSS, style kustom)
│   └── app.css
├── js/                         # Berkas script klien
│   └── app.js
├── views/                      # Template tampilan UI Web (Blade Templates)
│   ├── admin/                  # Antarmuka panel admin (Master data, Laporan, Transaksi)
│   ├── auth/                   # Halaman masuk, daftar, dan verifikasi OTP email
│   ├── components/             # Komponen UI modular (Logo, dll.)
│   ├── emails/                 # Desain template email verifikasi
│   ├── layouts/                # Master layout admin & web
│   ├── partials/               # Widget parsial (dropdown notifikasi, dll.)
│   ├── user/                   # Halaman pengguna utama:
│   │   ├── dashboard.blade.php # Dashboard pengguna
│   │   ├── chat.blade.php      # Percakapan & Video Call WebRTC
│   │   ├── battle.blade.php    # Duel kuis keahlian 1v1
│   │   ├── discover.blade.php  # Eksplorasi mitra & barter keahlian
│   │   └── profile.blade.php   # Manajemen profil & skill
│   ├── landing.blade.php       # Landing page publik
│   └── welcome.blade.php
└── README.md
```

---

## Hubungan dengan Backend

Backend Laravel telah dikonfigurasikan di [`backend/config/view.php`](../backend/config/view.php) untuk membaca template tampilan langsung dari direktori `frontend/views/`. 

Setiap perubahan pada tampilan web di folder ini akan langsung tampil secara otomatis pada website tanpa perlu kompilasi ulang.
