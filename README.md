# FlipPlay REST API (Laravel 12)

REST API untuk studi kasus **FlipPlay** — pengembangan dari simulasi OOP berbasis terminal di Modul 3 (`flipplay-engine`) menjadi API sungguhan yang terhubung ke database MySQL, dengan Migration, Model Eloquent, Controller CRUD, Form Request Validation, API Resource, dan custom action pada relasi many-to-many.

**Modul 5 (lanjutan):** autentikasi **JWT**, otorisasi berbasis role (**RBAC**), dan **unggah file** yang digabungkan dalam fitur **Creator Studio** — area pengelolaan konten yang hanya dapat diakses role `creator`.

## Kebutuhan

- PHP >= 8.2 (diuji dengan PHP 8.3.33, ekstensi `sodium` aktif)
- Composer 2.x
- MySQL 8.x (diuji dengan XAMPP/Laragon + MySQL)
- Node.js (opsional, untuk menjalankan koleksi via Newman)

## Cara Menjalankan

```powershell
cd D:\tailwindcs\flipplay-api

# 1. Salin environment & set kunci aplikasi
copy .env.example .env
php artisan key:generate

# 2. Sesuaikan .env (sudah diatur untuk demo ini)
#    DB_CONNECTION=mysql  DB_HOST=127.0.0.1  DB_DATABASE=flipplay
#    DB_USERNAME=root     DB_PASSWORD=

# 3. Install dependensi + kunci rahasia JWT
composer install
php artisan vendor:publish --provider="PHPOpenSourceSaver\JWTAuth\Providers\LaravelServiceProvider"
php artisan jwt:secret          # mengisi JWT_SECRET di .env

# 4. Migrasi + seeder (membuat akun creator & user) + symlink storage
mysql -uroot -e "CREATE DATABASE flipplay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate:fresh --seed
php artisan storage:link        # file unggahan diakses via /storage/...

# 5. Jalankan server
php artisan serve --host=127.0.0.1 --port=8000
```

API aktif di `http://127.0.0.1:8000`.

### Akun bawaan (dibuat oleh seeder)

| Email | Password | Role |
|---|---|---|
| `creator@flipplay.test` | `password` | **creator** (akses Creator Studio) |
| `user@flipplay.test` | `password` | `user` (ditolak dari Creator Studio) |

> Role `creator` **hanya** dibuat melalui seeder — register selalu menghasilkan role `user`.

## Struktur Entitas (Mapping Modul 3 → Laravel)

| Modul 3 (OOP) | Laravel 12 (Database) |
|---|---|
| `abstract class Media` + subclass Anime/Manga/Drama/LightNovel | Tabel `media` (satu tabel, kolom `type` + kolom detail nullable) |
| `class User` dengan `Library $collection` | Tabel `users` + relasi `belongsToMany` |
| `Library::add()` (cek duplikat) | Tabel pivot `media_user` + `unique(user_id, media_id)` |
| `Library::searchByTitle()` | Query filter `?search=` pada `GET /api/media` |
| `DuplicateMediaException` | Validasi `unique` (422) & cek duplikat attach (422) |

### Tabel

- **`media`** — `id`, `title` (unique), `type` (enum: anime/manga/drama/light_novel), `genre`, `year`, `rating`, plus kolom detail nullable: `episodes`, `studio`, `chapters`, `volumes`, `author`, `network`, `country`, `status`, dan **`thumbnail`** (path file unggahan di disk public).
- **`users`** — `id`, `name`, `email` (unique), `password` (hashed), **`role`** (enum: `user` default | `creator`).
- **`media_user`** (pivot many-to-many) — `user_id` FK, `media_id` FK, `unique(user_id, media_id)`.

### Relasi Eloquent

```php
// App\Models\Media
public function users(): BelongsToMany
{
    return $this->belongsToMany(User::class)->withTimestamps();
}

// App\Models\User
public function media(): BelongsToMany
{
    return $this->belongsToMany(Media::class)->withTimestamps();
}
```

## Daftar Endpoint

Verifikasi dengan `php artisan route:list`.

### Public (tanpa token)

| Method | Endpoint | Fungsi | Controller |
|---|---|---|---|
| GET | `/api/media` | Daftar media (+ `?search=` judul, `?type=` jenis) | `MediaController@index` |
| GET | `/api/media/{media}` | Detail media + pengguna pemilik koleksi (`whenLoaded('users')`) | `MediaController@show` |
| POST | `/api/media` | Tambah media baru | `MediaController@store` |
| PUT/PATCH | `/api/media/{media}` | Perbarui media | `MediaController@update` |
| DELETE | `/api/media/{media}` | Hapus media | `MediaController@destroy` |
| GET | `/api/users` | Daftar pengguna + koleksinya (`whenLoaded('media')`) | `CollectionController@users` |
| GET | `/api/users/{user}/media` | Koleksi media milik pengguna | `CollectionController@index` |
| POST | `/api/users/{user}/media/{media}` | **Custom action**: tambah media ke koleksi | `CollectionController@store` |
| DELETE | `/api/users/{user}/media/{media}` | **Custom action**: hapus media dari koleksi | `CollectionController@destroy` |
| POST | `/api/auth/register` | Daftar akun (role selalu `user`) | `AuthController@register` |
| POST | `/api/auth/login` | Login → mengembalikan **token JWT** | `AuthController@login` |

### Protected — `auth:api` (token JWT wajib)

| Method | Endpoint | Fungsi | Gagal |
|---|---|---|---|
| POST | `/api/auth/logout` | Mencabut (blacklist) token aktif | 401 |
| GET | `/api/auth/me` | Profil pengguna dari token | 401 |

### Creator Studio — `auth:api` + `role:creator`

| Method | Endpoint | Fungsi | Gagal |
|---|---|---|---|
| GET | `/api/studio/media` | Daftar konten | 401 / 403 |
| GET | `/api/studio/media/{media}` | Detail konten | 401 / 403 / 404 |
| POST | `/api/studio/media` | Tambah konten (+ **thumbnail** multipart) | 401 / 403 / 422 |
| PUT/PATCH | `/api/studio/media/{media}` | Perbarui konten (+ thumbnail) | 401 / 403 / 422 / 404 |
| DELETE | `/api/studio/media/{media}` | Hapus konten (+ file thumbnail) | 401 / 403 / 404 |

**Ringkasan proteksi:** tanpa token → `401`; token valid tetapi role `user` → `403`; role `creator` → lolos.

## Contoh Request / Response

### Register — `POST /api/auth/register` → `201`

```json
{ "name": "Member Baru", "email": "baru@flipplay.test", "password": "rahasia123" }
```

> Kirim `"role": "creator"` sekalipun, respons tetap `"role": "user"` — role tidak pernah ditentukan dari request.

### Login — `POST /api/auth/login` → `200`

```json
{
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "user": { "id": 4, "name": "Creator FlipPlay", "email": "creator@flipplay.test", "role": "creator" }
}
```

Gunakan token pada header permintaan berikutnya:

```
Authorization: Bearer <token>
```

### Logout — `POST /api/auth/logout` → `200`

Token langsung di-blacklist. Memakai token yang sama lagi → **`401`** (sudah tidak berlaku).

### Tambah media — `POST /api/media`

Request:

```json
{
  "title": "Attack on Titan",
  "type": "anime",
  "genre": "Action, Dark Fantasy",
  "year": 2013,
  "rating": 9.0,
  "episodes": 89,
  "studio": "Wit Studio / MAPPA",
  "status": "completed"
}
```

Respons `201 Created`:

```json
{
  "data": {
    "id": 1,
    "title": "Attack on Titan",
    "type": "anime",
    "genre": "Action, Dark Fantasy",
    "year": 2013,
    "rating": 9,
    "episodes": 89,
    "studio": "Wit Studio / MAPPA",
    "status": "completed",
    "thumbnail": null,
    "created_at": "2026-11-26T05:55:27.000000Z",
    "updated_at": "2026-11-26T05:55:27.000000Z"
  }
}
```

### Unggah konten + thumbnail — `POST /api/studio/media` (multipart, `Authorization: Bearer <token creator>`)

```
title      = Studio Baru
type       = anime
genre      = Action
year       = 2026
rating     = 9.0
thumbnail  = (file gambar: jpeg/png/webp, maks 2 MB)
```

Respons `201 Created` — `thumbnail` berisi **URL publik** yang bisa langsung dibuka:

```json
{
  "data": {
    "id": 10,
    "title": "Studio Baru",
    "thumbnail": "http://127.0.0.1:8000/storage/thumbnails/WZACZQrkCMRVLvk9LLJc.png"
  }
}
```

Validasi upload gagal → `422`:

| Skenario | Pesan |
|---|---|
| Tipe file `.txt` | "Thumbnail harus berupa file gambar." |
| Format selain jpeg/png/webp | "Thumbnail harus berformat jpeg, png, jpg, atau webp." |
| Ukuran > 2 MB | "Ukuran thumbnail maksimal 2 MB." |

> Update thumbnail memakai **POST + field `_method=PUT`** (method spoofing), karena PHP tidak mem-parse body multipart untuk metode PUT.

### Validasi gagal — judul kosong → `422`

```json
{
  "message": "Judul media wajib diisi.",
  "errors": { "title": ["Judul media wajib diisi."] }
}
```

### Detail media + relasi — `GET /api/media/1`

```json
{
  "data": {
    "id": 1,
    "title": "Attack on Titan",
    "users": [
      { "id": 1, "name": "Willie Quitzon", "email": "eladio26@example.net", "role": "user" }
    ]
  }
}
```

### Tambah ke koleksi — `POST /api/users/1/media/1` → `201`
### Duplikat di koleksi — `POST` dua kali → `422`

```json
{ "message": "Media 'Attack on Titan' sudah ada di koleksi Willie Quitzon." }
```

### Hapus dari koleksi — `DELETE /api/users/1/media/1` → `204 No Content`

## Pengujian

Seluruh endpoint diuji dengan **Postman** — import `postman/FlipPlay.postman_collection.json` lalu klik **Run Collection** (folder berjalan berurutan & saling membutuhkan token).

- **60 request** (21 Modul 4 + 39 Modul 5), **39 test script otomatis**, **0 gagal** — diverifikasi juga lewat CLI: `npx newman run postman/FlipPlay.postman_collection.json`
- File uji upload ada di `postman/files/` (`valid.png`, `invalid.txt`, `large.png` 4,5 MB)

### Hasil uji Modul 4 (21 skenario)

| # | Skenario | Hasil |
|---|---|---|
| 1 | Store media valid | ✅ 201 |
| 2 | Store judul kosong | ✅ 422 |
| 3 | Store judul duplikat | ✅ 422 |
| 4 | Store rating > 10 | ✅ 422 |
| 5 | Store jenis tidak valid | ✅ 422 |
| 6 | Store tanpa tahun | ✅ 422 |
| 7 | Index daftar media | ✅ 200 |
| 8 | Search `?search=kimetsu` | ✅ 200 |
| 9 | Search tanpa hasil | ✅ 200 `[]` |
| 10 | Show media ada | ✅ 200 |
| 11 | Show media 999 | ✅ 404 |
| 12 | Update valid | ✅ 200 |
| 13 | Update judul duplikat | ✅ 422 |
| 14 | Daftar users | ✅ 200 |
| 15 | Koleksi user | ✅ 200 |
| 16 | Attach media ke koleksi | ✅ 201 |
| 17 | Attach dua kali | ✅ 422 |
| 18 | Attach ke user 999 | ✅ 404 |
| 19 | Attach media 999 | ✅ 404 |
| 20 | Detach bukan anggota | ✅ 404 |
| 21 | Detach anggota | ✅ 204 |

### Hasil uji Modul 5 (folder 7–12, 39 assertion otomatis)

| Folder | Skenario | Hasil |
|---|---|---|
| 7 Register | Register valid → 201 + role `user` | ✅ |
| 7 Register | Email duplikat → 422 | ✅ |
| 7 Register | Kirim `role: creator` → 201 **tetap role user** | ✅ |
| 7 Register | Input kosong → 422 | ✅ |
| 8 Login | Login creator → 200 + token + role creator | ✅ |
| 8 Login | Password salah → 401 | ✅ |
| 8 Login | Password kosong → 422 | ✅ |
| 9 Me/Logout | `me` dengan token → 200 | ✅ |
| 9 Me/Logout | `me` tanpa token → 401 | ✅ |
| 9 Me/Logout | `me` token rusak → 401 | ✅ |
| 9 Me/Logout | Logout → 200 | ✅ |
| 9 Me/Logout | **Pakai token setelah logout → 401** | ✅ |
| 9 Me/Logout | Login ulang → token baru | ✅ |
| 10 Studio | CRUD lengkap creator: 200/201/204 | ✅ |
| 10 Studio | Validasi judul kosong/duplikat → 422 | ✅ |
| 10 Studio | Media tidak ada → 404 | ✅ |
| 10 Studio | Delete dua kali → 404 | ✅ |
| 11 Upload | Gambar valid → 201 + URL thumbnail | ✅ |
| 11 Upload | **Buka URL publik → 200 (image)** | ✅ |
| 11 Upload | Ganti thumbnail (`_method=PUT`) → 200 + URL berubah | ✅ |
| 11 Upload | Tipe `.txt` → 422 | ✅ |
| 11 Upload | File 4,5 MB (> 2 MB) → 422 | ✅ |
| 11 Upload | Judul duplikat → 422 | ✅ |
| 11 Upload | Delete konten → 204 (file ikut terhapus) | ✅ |
| 12 RBAC | Role user GET/POST/DELETE studio → **403** | ✅ |
| 12 RBAC | Tanpa token → **401** | ✅ |
| 12 RBAC | Token rusak → **401** | ✅ |
| 12 RBAC | `me` tanpa token → 401 | ✅ |

## Mapping Ketentuan

### Modul 4

| Ketentuan | Implementasi |
|---|---|
| Satu repositori GitHub + project Laravel | Repo `flipplay-api` (public), Laravel 12 |
| Minimal dua entitas + relasi Eloquent | `Media` ↔ `User` via `belongsToMany` |
| Migration + pivot table | `create_media_table`, `create_media_user_table` (unique constraint) |
| Controller CRUD (index/show/store/update/destroy) | `app/Http/Controllers/MediaController.php` |
| Form Request Validation (judul wajib + unik) | `StoreMediaRequest`, `UpdateMediaRequest` |
| API Resource + `whenLoaded` | `MediaResource`, `UserResource` |
| `routes/api.php` + `php artisan route:list` | Route public/protected terpisah jelas |
| Custom action perubahan relasi antartabel | `POST/DELETE /api/users/{user}/media/{media}` (attach/detach pivot) |

### Modul 5

| Ketentuan | Implementasi |
|---|---|
| 1. Autentikasi JWT (register/login/logout/me) | `AuthController`, guard `api` (driver `jwt`), `config/jwt.php` + `JWT_SECRET` |
| Token login & token logout tidak dapat dipakai lagi | `auth('api')->attempt()` + blacklist `logout()` (cache database) |
| 2. Authentication middleware `auth:api` | Route group protected di `routes/api.php`; tanpa token → 401 JSON |
| Public & protected route terpisah jelas | 3 kelompok route: public / `auth:api` / `auth:api`+`role:creator` |
| 3. Dua role, default `user` | Kolom `role` enum default `user` + `$attributes` pada model |
| Role bukan dari request register; creator via seeder | `RegisterRequest` tanpa field role; `DatabaseSeeder` membuat `creator@flipplay.test` |
| Middleware role (ditolak jika tidak berhak) | `EnsureUserHasRole` (alias `role`) → 403 |
| 4. Creator Studio CRUD konten | `StudioMediaController` — `Route::apiResource` di `/api/studio/media` |
| Seluruh endpoint hanya role creator | Grup `middleware(['auth:api','role:creator'])` — role user ditolak 403 |
| 5. File upload tervalidasi, disk public, URL publik | `thumbnail`: `image\|mimes:jpeg,png,jpg,webp\|max:2048`, `store('thumbnails','public')`, `storage:link`, URL di respons |
| 6. Pengujian Postman (sukses & gagal) | `postman/FlipPlay.postman_collection.json` — 60 request, 39 assertion, 0 gagal |

## Struktur Folder

```text
flipplay-api/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php            ← register/login/logout/me (JWT)
│   │   │   ├── MediaController.php
│   │   │   ├── CollectionController.php
│   │   │   └── StudioMediaController.php     ← Creator Studio + upload thumbnail
│   │   ├── Middleware/
│   │   │   └── EnsureUserHasRole.php         ← RBAC (alias: role:creator)
│   │   ├── Requests/
│   │   │   ├── RegisterRequest.php           ← tanpa field role
│   │   │   ├── StoreMediaRequest.php
│   │   │   ├── UpdateMediaRequest.php
│   │   │   ├── StudioStoreMediaRequest.php   ← + aturan thumbnail
│   │   │   └── StudioUpdateMediaRequest.php  ← + aturan thumbnail
│   │   └── Resources/
│   │       ├── MediaResource.php             ← + URL thumbnail publik
│   │       └── UserResource.php              ← + role
│   └── Models/
│       ├── Media.php                         ← + fillable thumbnail
│       └── User.php                          ← JWTSubject + role default
├── config/
│   ├── auth.php                              ← guard api (driver jwt)
│   └── jwt.php                               ← konfigurasi package JWT
├── database/
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 2026_01_01_000001_create_media_table.php
│   │   ├── 2026_01_01_000002_create_media_user_table.php
│   │   ├── 2026_12_10_000001_add_role_to_users_table.php
│   │   └── 2026_12_10_000002_add_thumbnail_to_media_table.php
│   └── seeders/DatabaseSeeder.php            ← akun creator + user bawaan
├── postman/
│   ├── FlipPlay.postman_collection.json      ← 12 folder, 60 request
│   └── files/                                ← valid.png, invalid.txt, large.png
├── routes/api.php                            ← public / auth:api / role:creator
├── bootstrap/app.php                         ← alias middleware role + JSON error
├── DOKUMENTASI-MODUL5-6-KETENTUAN.md
└── README.md
```
