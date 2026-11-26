# Dokumentasi 6 Ketentuan Demo — FlipPlay REST API (Laravel 12)

File ini menjelaskan **letak kode** dan **fungsi** dari setiap ketentuan demo.

---

## 1. CRUD API lengkap (index, show, store, update, destroy) dengan status code tepat

**Letak:** `app/Http/Controllers/MediaController.php`

| Method | Fungsi | Baris | Endpoint | Status Code |
|---|---|---|---|---|
| `index()` | Menampilkan daftar media + filter `?search=` & `?type=` | 19–38 | `GET /api/media` | 200 |
| `show()` | Detail satu media + relasi pengguna pemiliknya | 41–47 | `GET /api/media/{media}` | 200 / 404 |
| `store()` | Menambah media baru dari input valid | 49–58 | `POST /api/media` | **201** Created |
| `update()` | Memperbarui data media | 61–69 | `PUT/PATCH /api/media/{media}` | 200 / 404 |
| `destroy()` | Menghapus media | 71–78 | `DELETE /api/media/{media}` | **204** No Content / 404 |

**Fungsi:** Menerapkan standar REST — `200` OK, `201` Created, `204` No Content,
`404` Not Found (media tidak ada, otomatis lewat route model binding),
`422` Unprocessable Entity (validasi gagal).

**Routing:** `routes/api.php` — `Route::apiResource('media', ...)`
(10 route terverifikasi lewat `php artisan route:list`).

---

## 2. Eloquent Relationship (migration, relasi antar entitas, eager loading)

**Letak:**

| Komponen | File | Baris |
|---|---|---|
| Tabel `media` | `database/migrations/2026_01_01_000001_create_media_table.php` | — |
| Pivot `media_user` (FK + unique) | `database/migrations/2026_01_01_000002_create_media_user_table.php` | 18–23 |
| Relasi `Media → User` | `app/Models/Media.php` | 53 |
| Relasi `User → Media` | `app/Models/User.php` | 29 |
| Eager loading | `app/Http/Controllers/CollectionController.php` | 21 |
| Lazy/explicit load | `app/Http/Controllers/MediaController.php` | 43 |

**Fungsi:**
- **Migration** mendefinisikan struktur tabel: `media_user` punya
  `foreignId(...)->constrained()->cascadeOnDelete()` (FK) dan
  `unique(['user_id','media_id'])` (satu user tidak boleh punya media sama dua kali).
- **`belongsToMany()`** merepresentasikan koleksi media milik pengguna (relasi many-to-many).
- **Eager loading** `User::with('media')` mencegah query N+1 saat daftar user.

---

## 3. Form Request Validation & penanganan error 422

**Letak:**

| File | Fungsi |
|---|---|
| `app/Http/Requests/StoreMediaRequest.php` | Validasi saat **POST** (baris 23–48 rules, 53–65 pesan) |
| `app/Http/Requests/UpdateMediaRequest.php` | Validasi saat **PUT/PATCH** (baris 23–48) |

**Fungsi:**
- `StoreMediaRequest`: `title` → `required|string|unique:media,title`
  (judul wajib diisi & tidak duplikat), `type` → `in:anime,manga,drama,light_novel`,
  `rating` → `numeric|min:0|max:10`, dll.
- `UpdateMediaRequest`: `Rule::unique('media','title')->ignore($this->route('media'))`
  — unik kecuali record itu sendiri.
- `messages()` memberi pesan error Bahasa Indonesia.
- **Hasil:** input gagal → response **422** `{"message": "...", "errors": {...}}`.

---

## 4. API Resource (format response konsisten, termasuk whenLoaded)

**Letak:**

| File | Fungsi |
|---|---|
| `app/Http/Resources/MediaResource.php` | Format JSON media (baris 16–37) |
| `app/Http/Resources/UserResource.php` | Format JSON user (baris 16–30) |

**Fungsi:**
- Semua response terbungkus konsisten `{"data": ...}`.
- `whenLoaded('users')` (MediaResource baris 34) & `whenLoaded('media')`
  (UserResource baris 23): relasi **hanya muncul bila dimuat** —
  contoh `GET /api/media/1` menampilkan array `users`, sedangkan
  `GET /api/media` tidak (lebih hemat query).

---

## 5. Custom action di luar CRUD standar (attach/detach relasi)

**Letak:** `app/Http/Controllers/CollectionController.php`

| Method | Baris | Endpoint | Fungsi |
|---|---|---|---|
| `users()` | 19–22 | `GET /api/users` | Daftar user + koleksinya |
| `index()` | 27–30 | `GET /api/users/{user}/media` | Koleksi media milik user |
| `store()` | 37–53 | `POST /api/users/{user}/media/{media}` | **attach** — tambah media ke koleksi |
| `destroy()` | 57–66 | `DELETE /api/users/{user}/media/{media}` | **detach** — hapus dari koleksi |

**Fungsi:**
- `attach()`/`detach()` **mengubah tabel pivot `media_user`** — perubahan relasi antar entitas.
- Duplikat → **422** `"Media '...' sudah ada di koleksi ..."`; media/user tidak ada → **404**.

---

## 6. Pengujian endpoint — happy path & failure path (Postman)

**Letak:**

| File | Fungsi |
|---|---|
| `postman/FlipPlay.postman_collection.json` | Koleksi 21 request siap import |
| `README.md` (bagian Pengujian) | Tabel hasil uji 21/21 PASS |

**Fungsi:** Mengunduh seluruh skenario uji sekali klik di Postman:

| Kategori | Skenario | Ekspektasi |
|---|---|---|
| Happy path | store valid, index, show, update, attach, detach, search | 200/201/204 |
| Failure path | judul kosong, judul duplikat, rating > 10, type invalid | 422 |
| Failure path | media 999, user 999, detach bukan anggota | 404 |
| Failure path | attach media dua kali | 422 |

**Cara pakai:** Postman → Import → pilih file tersebut → jalankan per request.

---

## Peta cepat

```text
flipplay-api/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── MediaController.php        ← Ketentuan 1 (CRUD + status code)
│   │   │   └── CollectionController.php   ← Ketentuan 2 (eager load) & 5 (attach/detach)
│   │   ├── Requests/
│   │   │   ├── StoreMediaRequest.php      ← Ketentuan 3 (validasi POST)
│   │   │   └── UpdateMediaRequest.php     ← Ketentuan 3 (validasi PUT/PATCH)
│   │   └── Resources/
│   │       ├── MediaResource.php          ← Ketentuan 4 (whenLoaded 'users')
│   │       └── UserResource.php           ← Ketentuan 4 (whenLoaded 'media')
│   └── Models/
│       ├── Media.php                      ← Ketentuan 2 (belongsToMany)
│       └── User.php                       ← Ketentuan 2 (belongsToMany)
├── database/migrations/
│   ├── 2026_01_01_000001_create_media_table.php       ← Ketentuan 2
│   └── 2026_01_01_000002_create_media_user_table.php  ← Ketentuan 2 (FK + pivot)
├── routes/api.php                         ← Seluruh endpoint (route:list)
├── postman/FlipPlay.postman_collection.json ← Ketentuan 6
└── README.md                              ← Ketentuan 6 (hasil uji 21/21)
```
