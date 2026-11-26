# FlipPlay REST API (Laravel 12)

REST API untuk studi kasus **FlipPlay** — pengembangan dari simulasi OOP berbasis terminal di Modul 3 (`flipplay-engine`) menjadi API sungguhan yang terhubung ke database MySQL, dengan Migration, Model Eloquent, Controller CRUD, Form Request Validation, API Resource, dan custom action pada relasi many-to-many.

## Kebutuhan

- PHP >= 8.2 (diuji dengan PHP 8.3.33)
- Composer 2.x
- MySQL 8.x (diuji dengan Laragon + MySQL 8.4.3)

## Cara Menjalankan

```powershell
cd D:\tailwindcs\flipplay-api

# 1. Salin environment & set kunci aplikasi
copy .env.example .env
php artisan key:generate

# 2. Sesuaikan .env (sudah diatur untuk demo ini)
#    DB_CONNECTION=mysql
#    DB_HOST=127.0.0.1
#    DB_PORT=3306
#    DB_DATABASE=flipplay
#    DB_USERNAME=root
#    DB_PASSWORD=

# 3. Buat database lalu migrasi + seeder
mysql -uroot -e "CREATE DATABASE flipplay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --seed

# 4. Jalankan server
php artisan serve --host=127.0.0.1 --port=8000
```

API aktif di `http://127.0.0.1:8000`.

## Struktur Entitas (Mapping Modul 3 → Laravel)

| Modul 3 (OOP) | Laravel 12 (Database) |
|---|---|
| `abstract class Media` + subclass Anime/Manga/Drama/LightNovel | Tabel `media` (satu tabel, kolom `type` + kolom detail nullable) |
| `class User` dengan `Library $collection` | Tabel `users` + relasi `belongsToMany` |
| `Library::add()` (cek duplikat) | Tabel pivot `media_user` + `unique(user_id, media_id)` |
| `Library::searchByTitle()` | Query filter `?search=` pada `GET /api/media` |
| `DuplicateMediaException` | Validasi `unique` (422) & cek duplikat attach (422) |

### Tabel

- **`media`** — `id`, `title` (unique), `type` (enum: anime/manga/drama/light_novel), `genre`, `year`, `rating`, plus kolom detail nullable: `episodes`, `studio`, `chapters`, `volumes`, `author`, `network`, `country`, `status`.
- **`users`** — `id`, `name`, `email` (unique), `password` (nullable, demo tanpa auth).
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

## Contoh Request / Response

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
    "created_at": "2026-11-26T05:55:27.000000Z",
    "updated_at": "2026-11-26T05:55:27.000000Z"
  }
}
```

### Validasi gagal — judul kosong → `422`

```json
{
  "message": "Judul media wajib diisi.",
  "errors": { "title": ["Judul media wajib diisi."] }
}
```

### Validasi gagal — judul duplikat → `422`

```json
{
  "message": "Judul media sudah ada di katalog FlipPlay.",
  "errors": { "title": ["Judul media sudah ada di katalog FlipPlay."] }
}
```

### Detail media + relasi — `GET /api/media/1`

```json
{
  "data": {
    "id": 1,
    "title": "Attack on Titan",
    "users": [
      { "id": 1, "name": "Willie Quitzon", "email": "eladio26@example.net" }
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

Seluruh endpoint diuji dengan dua cara:

1. **Postman** — import `postman/FlipPlay.postman_collection.json` (berisi 21 request: happy path + skenario gagal).
2. **Ringkasan hasil uji otomatis** (21/21 PASS):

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

## Mapping Ketentuan Demo

| Ketentuan | Implementasi |
|---|---|
| Satu repositori GitHub + project Laravel | Repo `flipplay-api` (public), Laravel 12.74.0 |
| Minimal dua entitas + relasi Eloquent | `Media` ↔ `User` via `belongsToMany` |
| Migration + pivot table | `create_media_table`, `create_media_user_table` (unique constraint) |
| Controller CRUD (index/show/store/update/destroy) | `app/Http/Controllers/MediaController.php` |
| Form Request Validation (judul wajib + unik) | `StoreMediaRequest`, `UpdateMediaRequest` |
| API Resource + `whenLoaded` | `MediaResource`, `UserResource` |
| `routes/api.php` + `php artisan route:list` | 10 route terdaftar |
| Custom action perubahan relasi antartabel | `POST/DELETE /api/users/{user}/media/{media}` (attach/detach pivot) |

## Struktur Folder

```text
flipplay-api/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── MediaController.php
│   │   │   └── CollectionController.php
│   │   ├── Requests/
│   │   │   ├── StoreMediaRequest.php
│   │   │   └── UpdateMediaRequest.php
│   │   └── Resources/
│   │       ├── MediaResource.php
│   │       └── UserResource.php
│   └── Models/
│       ├── Media.php
│       └── User.php
├── database/
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 2026_01_01_000001_create_media_table.php
│   │   └── 2026_01_01_000002_create_media_user_table.php
│   └── seeders/DatabaseSeeder.php
├── postman/FlipPlay.postman_collection.json
├── routes/api.php
└── README.md
```
