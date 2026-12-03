# Praktikum API — Laravel REST API

Repositori project praktikum REST API menggunakan **Laravel 13** dan **Laravel Sanctum** yang mengimplementasikan **Authentikasi**, **Otorisasi** (*Token Abilities* & *Policy/Role*), **CRUD**, **Validation**, **Integration Testing**, dan **Unit Testing**.

## Dokumentasi & Laporan Praktikum

Laporan lengkap praktikum dapat dibaca pada file **[LAPORAN_PRAKTIKUM.md](LAPORAN_PRAKTIKUM.md)**.

## Fitur Utama

- **Authentikasi (`AuthController`)**: Register, Login (dengan penerbitan Sanctum Bearer Token & scoped abilities), Profile, dan Logout.
- **Otorisasi (`BlogPolicy` & Middleware `abilities:*`)**: Pembatasan akses berdasarkan token abilities (`blogs:read`, `blogs:create`, `blogs:update`, `blogs:delete`) serta kepemilikan data dan peran (`admin` / `user`).
- **CRUD (`BlogController` & `BukuController`)**: Pengelolaan resource `Blog` (terautentikasi) dan `Buku` dengan Laravel API Resources (`BlogResource`, `BukuResource`).
- **Validation**: Form Request validation (`RegisterRequest`, `LoginRequest`, `StoreBlogRequest`, `UpdateBlogRequest`, `StoreBukuRequest`, `UpdateBukuRequest`).
- **Testing (Pest)**: Unit Tests (`tests/Unit/`) dan Integration/Feature Tests (`tests/Feature/`).

## Menjalankan Aplikasi & Pengujian

```bash
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Menjalankan seluruh pengujian:

```bash
php artisan test --compact
```
