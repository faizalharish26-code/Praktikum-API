# Laporan Praktikum API — Laravel REST API

## Identitas & Informasi Project

- **Nama Project**: Praktikum API (`faizalharish26-code/Praktikum-API`)
- **Framework**: Laravel `13.31.0` (PHP `8.4`)
- **Autentikasi API**: Laravel Sanctum `^4.5`
- **Testing Framework**: Pest `^5.2` (`pestphp/pest-plugin-laravel`)
- **Code Formatter**: Laravel Pint
- **Database**: SQLite (konfigurasi testing `:memory:` pada `phpunit.xml`)

---

## Ringkasan Fitur yang Diimplementasikan

Project ini mengimplementasikan REST API berbasis Laravel yang mencakup enam komponen utama:

1. **Authentikasi**: Registrasi akun, login dengan penerbitan Bearer token Laravel Sanctum beserta *scoped token abilities*, pengecekan profil pengguna, dan logout (pencabutan token).
2. **Otorisasi**: Perlindungan berlapis menggunakan middleware `auth:sanctum`, pemeriksaan *token abilities* (`abilities:blogs:read`, `abilities:blogs:create`, `abilities:blogs:update`, `abilities:blogs:delete`), serta *policy authorization* berbasis kepemilikan dan peran (`admin` vs `user`) pada `BlogPolicy`.
3. **CRUD**: Operasi *Create, Read (Browse & Detail), Update, Delete* pada resource `Blog` (terautentikasi & terotorisasi) dan resource `Buku`.
4. **Validation**: Validasi input terstruktur menggunakan Laravel Form Request (`RegisterRequest`, `LoginRequest`, `StoreBlogRequest`, `UpdateBlogRequest`, `StoreBukuRequest`, `UpdateBukuRequest`) dengan pesan error yang jelas dan respons JSON `422 Unprocessable Entity`.
5. **Integration Testing**: Pengujian alur HTTP end-to-end terhadap endpoint API dan database SQLite pada `tests/Feature/`.
6. **Unit Testing**: Pengujian terisolasi terhadap logika domain dan policy pada `tests/Unit/`.

---

## Daftar Endpoint API

Semua endpoint didefinisikan pada `routes/api.php` dengan prefix `/api`.

### Endpoint Autentikasi

| Method | Endpoint | Middleware | Controller | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | Public | `AuthController@register` | Mendaftarkan user baru (`role = user`) |
| `POST` | `/api/login` | Public | `AuthController@login` | Login & menerbitkan Sanctum Bearer token |
| `GET` | `/api/profile` | `auth:sanctum` | `AuthController@profile` | Menampilkan profil user terautentikasi |
| `POST` | `/api/logout` | `auth:sanctum` | `AuthController@logout` | Mencabut token aktif (*current access token*) |

### Endpoint CRUD Blog (Protected)

| Method | Endpoint | Middleware | Controller | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/blogs` | `auth:sanctum`, `abilities:blogs:read` | `BlogController@browse` | Menampilkan daftar blog beserta penulis & metrik konten |
| `GET` | `/api/blog/{blog}` | `auth:sanctum`, `abilities:blogs:read` | `BlogController@read` | Menampilkan detail blog (pemilik atau `admin`) |
| `POST` | `/api/blogs` | `auth:sanctum`, `abilities:blogs:create` | `BlogController@add` | Menambahkan blog baru milik user login |
| `PUT` | `/api/blog/{blog}` | `auth:sanctum`, `abilities:blogs:update` | `BlogController@edit` | Mengubah blog (pemilik atau `admin`) |
| `DELETE` | `/api/blog/{blog}` | `auth:sanctum`, `abilities:blogs:delete` | `BlogController@delete` | Menghapus blog (pemilik atau `admin`) |

### Endpoint CRUD Buku

| Method | Endpoint | Controller | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/buku` | `BukuController@index` | Menampilkan seluruh data buku |
| `GET` | `/api/buku/{id}` | `BukuController@show` | Menampilkan detail buku berdasarkan ID |
| `POST` | `/api/buku` | `BukuController@store` | Menambahkan data buku baru |
| `PUT` | `/api/buku/{id}` | `BukuController@update` | Mengubah data buku berdasarkan ID |
| `DELETE` | `/api/buku/{id}` | `BukuController@destroy` | Menghapus data buku berdasarkan ID |

---

## 1. Authentikasi

Implementasi autentikasi berada di `app/Http/Controllers/Api/AuthController.php` dan menggunakan trait `Laravel\Sanctum\HasApiTokens` pada model `app/Models/User.php`.

### Alur Autentikasi

1. **Register (`POST /api/register`)**:
   - Memvalidasi `name`, `email` (unik), dan `password` (minimal 8 karakter & terkonfirmasi).
   - Menetapkan `role` default sebagai `user` (`User::ROLE_USER`) agar pengguna publik tidak dapat menetapkan dirinya sebagai `admin`.
   - Password di-hash secara otomatis melalui cast `'password' => 'hashed'` pada model `User`.
2. **Login (`POST /api/login`)**:
   - Memverifikasi kecocokan `email` dan `password` menggunakan `Hash::check()`. Jika gagal, mengembalikan error validasi `422` dengan pesan `Credentials tidak valid.`.
   - Menerima parameter opsional `mode` (`read`, `edit`, `delete`, `manage`; default `read`) yang dipetakan melalui `App\Support\TokenAbilityResolver` menjadi daftar *token abilities*.
   - Menghasilkan token melalui `$user->createToken("blog-{$mode}", $abilities)->plainTextToken`.
3. **Profile (`GET /api/profile`) & Logout (`POST /api/logout`)**:
   - Endpoint dilindungi middleware `auth:sanctum` menggunakan header `Authorization: Bearer <token>`.
   - Saat logout, `$request->user()->currentAccessToken()?->delete()` menghapus token aktif dari tabel `personal_access_tokens` sehingga token tidak dapat digunakan lagi.

**Contoh Respons Login (`200 OK`)**:

```json
{
  "token_type": "Bearer",
  "token": "1|examplePlainTextSanctumToken",
  "abilities": [
    "blogs:read",
    "blogs:create",
    "blogs:update",
    "blogs:delete"
  ],
  "user": {
    "id": 1,
    "name": "Test User",
    "email": "test@example.com",
    "role": "user"
  }
}
```

---

## 2. Otorisasi

Otorisasi diterapkan secara berlapis (*defense in depth*) untuk memastikan pengguna hanya dapat melakukan aksi sesuai izin token dan kepemilikan data:

### a. Token Abilities (Sanctum Middleware)

Dikonfigurasi pada `bootstrap/app.php` dengan alias middleware `'abilities' => CheckAbilities::class` dan dikelola oleh `app/Support/TokenAbilityResolver.php`:

| Mode Login | Abilities yang Diberikan |
| :--- | :--- |
| `read` (default) | `['blogs:read']` |
| `edit` | `['blogs:read', 'blogs:update']` |
| `delete` | `['blogs:read', 'blogs:delete']` |
| `manage` | `['blogs:read', 'blogs:create', 'blogs:update', 'blogs:delete']` |

Jika token tidak memiliki ability yang dipersyaratkan oleh rute (misalnya token mode `read` mencoba `POST /api/blogs`), middleware mengembalikan status `403 Forbidden`.

### b. Role & Ownership Authorization (`BlogPolicy`)

Diimplementasikan di `app/Policies/BlogPolicy.php` dan dipanggil dari `BlogController` melalui `Gate::authorize(...)`:

- **Pemilik Resource (`$blog->user_id === $user->id`)**: Diizinkan untuk `view`, `update`, dan `delete` blog miliknya sendiri.
- **Role `admin` (`$user->isAdmin()`)**: Diizinkan untuk `view`, `update`, dan `delete` seluruh blog termasuk milik pengguna lain (untuk kebutuhan moderasi).
- **Pengguna Biasa Bukan Pemilik**: Ditolak dengan status `403 Forbidden` dan pesan otorisasi yang sesuai.

---

## 3. CRUD

Operasi CRUD tersedia pada dua controller API:

- **`App\Http\Controllers\Api\BlogController`**:
  - `browse()` (`GET /api/blogs`): Mengambil daftar blog menggunakan eager loading `Blog::with('user:id,name')` untuk mencegah N+1 query dan memformat output lewat `App\Http\Resources\BlogResource` (menyertakan `excerpt`, `word_count`, dan `reading_time_minutes` dari `App\Support\BlogContentAnalyzer`).
  - `read(Blog $blog)` (`GET /api/blog/{blog}`): Menggunakan route model binding (otomatis `404` jika tidak ditemukan) dan `Gate::authorize('view', $blog)`.
  - `add(StoreBlogRequest $request)` (`POST /api/blogs`): Membuat blog baru melalui relasi `$request->user()->blogs()->create($request->validated())` sehingga `user_id` otomatis terikat ke pengguna terautentikasi, mengembalikan `201 Created`.
  - `edit(UpdateBlogRequest $request, Blog $blog)` (`PUT /api/blog/{blog}`): Memvalidasi input, memeriksa `Gate::authorize('update', $blog)`, lalu memperbarui data blog.
  - `delete(Blog $blog)` (`DELETE /api/blog/{blog}`): Memeriksa `Gate::authorize('delete', $blog)` dan menghapus record blog.
- **`App\Http\Controllers\Api\BukuController`**:
  - Mengimplementasikan `index`, `show`, `store`, `update`, dan `destroy` pada model `App\Models\Buku` menggunakan `App\Http\Resources\BukuResource`.

---

## 4. Validation

Setiap endpoint input menggunakan kelas Form Request khusus pada `app/Http/Requests/Api/` dan hanya meneruskan data hasil `$request->validated()` ke model (mencegah *mass-assignment* atribut sensitif):

| Form Request | Aturan Validasi Utama |
| :--- | :--- |
| `RegisterRequest` | `name`: required, string, max:255; `email`: required, email, unique:users,email; `password`: required, min:8, confirmed |
| `LoginRequest` | `email`: required, email; `password`: required, string; `mode`: nullable, in:`read,edit,delete,manage` |
| `StoreBlogRequest` | `title`: required, string, min:3, max:255; `content`: required, string, min:10 |
| `UpdateBlogRequest` | `title`: required, string, min:3, max:255; `content`: required, string, min:10 |
| `StoreBukuRequest` | `judul`: required, string, max:255; `penulis`: required, string, max:255 |
| `UpdateBukuRequest` | `judul`: sometimes, required, string, max:255; `penulis`: sometimes, required, string, max:255 |

Karena `bootstrap/app.php` mengonfigurasi `$exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson())`, kegagalan validasi secara konsisten menghasilkan respons JSON dengan status `422 Unprocessable Entity` dan objek `errors`.

---

## 5. Integration Testing

Integration test (Feature test di Pest) berada di `tests/Feature/` dengan trait `LazilyRefreshDatabase` (`tests/Pest.php`) yang menjalankan migrasi penuh pada SQLite `:memory:`:

- **`tests/Feature/AuthApiTest.php`**:
  - Registrasi valid (`201`), payload kosong (`422`), email duplikat (`422`), password terlalu pendek/tidak cocok (`422`), serta verifikasi hashing password dan role default `user`.
  - Login dengan mode default (`read`), semua mode token (`read`, `edit`, `delete`, `manage`), kredensial salah (`422`), mode tidak valid (`422`).
  - Akses `/api/profile` tanpa token (`401`) dan dengan Bearer token valid (`200`).
  - Logout mencabut token dari `personal_access_tokens` (`200`) dan menolak penggunaan ulang token (`401`).
- **`tests/Feature/BlogApiTest.php`**:
  - Penolakan `401` pada seluruh endpoint blog ketika tidak terautentikasi.
  - Operasi CRUD lengkap (`browse`, `read`, `add`, `edit`, `delete`) beserta verifikasi status HTTP, struktur JSON, dan perubahan database (`assertDatabaseHas`, `assertModelMissing`).
  - Pembatasan *token abilities* (`403` ketika token tidak punya ability `blogs:create`, `blogs:update`, atau `blogs:delete`).
  - Pembatasan kepemilikan dan peran (`403` untuk user lain yang bukan pemilik, `200` untuk `admin`).
  - Validasi input (`422` pada payload invalid tanpa mengubah database) dan `404` untuk ID yang tidak ada.
- **`tests/Feature/BukuApiTest.php`**:
  - Pengujian CRUD lengkap, validasi `422`, dan respons `404` pada endpoint `/api/buku`.
- **`tests/Feature/ExampleTest.php`**:
  - Pengujian dasar halaman utama (`GET /` mengembalikan `200`).

---

## 6. Unit Testing

Unit test berada di `tests/Unit/` untuk menguji logika bisnis murni dan aturan otorisasi secara terisolasi:

- **`tests/Unit/Support/TokenAbilityResolverTest.php`**:
  - Memverifikasi pemetaan default `null` ke `['blogs:read']`, pemetaan seluruh mode (`read`, `edit`, `delete`, `manage`), pengecualian `InvalidArgumentException` pada mode invalid, `isValidMode()`, `availableModes()`, dan `grantsAbility()` (termasuk wildcard `*`).
- **`tests/Unit/Support/BlogContentAnalyzerTest.php`**:
  - Memverifikasi `wordCount()` (teks kosong, spasi berlebih, tag HTML), `estimatedReadingMinutes()` (0 menit untuk kosong, pembulatan ke atas, validasi kecepatan baca `<= 0`), dan `excerpt()` (pemotongan teks, elipsis `...`, validasi panjang minimal `< 1`).
- **`tests/Unit/Policies/BlogPolicyTest.php`**:
  - Memverifikasi matriks otorisasi `BlogPolicy` (`viewAny`, `view`, `create`, `update`, `delete`) untuk pemilik, user biasa non-pemilik (beserta pesan penolakan), dan `admin`.
- **`tests/Unit/ExampleTest.php`**:
  - Pengujian unit dasar bawaan.

### Hasil Eksekusi Pengujian

Pengujian dijalankan menggunakan Pest (`vendor/bin/pest`):

- **Unit Test Suite (`vendor/bin/pest --testsuite=Unit`)**: `18 passed` (`38 assertions`)
- **Feature / Integration Test Suite (`vendor/bin/pest --testsuite=Feature`)**: `45 passed` (`147 assertions`)
- **Total Keseluruhan (`php artisan test --compact`)**: `63 passed` (`185 assertions`)

---

## Cara Menjalankan Project & Pengujian

1. Install dependensi dan siapkan file environment:

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

2. Jalankan migrasi dan seeder database:

   ```bash
   php artisan migrate --seed
   ```

3. Jalankan server lokal Laravel:

   ```bash
   php artisan serve
   ```

4. Jalankan seluruh unit test dan integration test:

   ```bash
   php artisan test --compact
   ```
