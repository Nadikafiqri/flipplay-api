# Peta Ketentuan Modul 5 — JWT Auth, RBAC & Creator Studio

Panduan cepat: **ketentuan mana → dikerjakan di file mana**. Cocok dibuka saat presentasi atau penilaian.

Dokumentasi detail (penjelasan tiap ketentuan): [`DOKUMENTASI-MODUL5-6-KETENTUAN.md`](DOKUMENTASI-MODUL5-6-KETENTUAN.md)

---

## 1. 🔑 Autentikasi JWT

| File | Yang dikerjakan |
|---|---|
| `app/Http/Controllers/AuthController.php` | Endpoint `register()` (baris 17), `login()` (30), `logout()` (52), `me()` (64) |
| `app/Http/Requests/RegisterRequest.php` | Validasi register — **hanya name/email/password, tanpa field role** |
| `app/Models/User.php` | `implements JWTSubject` (`getJWTIdentifier`, `getJWTCustomClaims`) + role default |
| `config/auth.php` | Guard `api` → `driver: jwt` |
| `config/jwt.php` + `.env` | `JWT_SECRET` (via `php artisan jwt:secret`), TTL 60 menit, blacklist aktif |
| `composer.json` | Package `php-open-source-saver/jwt-auth` v2.10 |

**Endpoint:** `POST /api/auth/register` (201), `POST /api/auth/login` (200 + token), `POST /api/auth/logout` (200), `GET /api/auth/me` (200)
**Uji:** folder Postman **7–9** — termasuk "token setelah logout → 401" ✅

---

## 2. 🛡 Middleware & Proteksi Route

| File | Yang dikerjakan |
|---|---|
| `routes/api.php` | **3 kelompok route berlabel jelas:** |
| | • Baris 32–49 — **PUBLIC**: `/api/media`, `/api/users/*`, `/api/auth/register\|login` |
| | • Baris 52–55 — **PROTECTED** `auth:api`: `/api/auth/logout\|me` |
| | • Baris 62–64 — **CREATOR** `auth:api` + `role:creator`: `/api/studio/media` |
| `bootstrap/app.php` | Error JSON selalu untuk `/api/*` (`shouldRenderJsonWhen`) |

**Bukti:** tanpa token / token rusak → **401** pada semua route protected
**Uji:** folder Postman **9 & 12** ("me tanpa token → 401", "GET studio tanpa token → 401") ✅

---

## 3. 👥 Otorisasi Berbasis Role (RBAC)

| File | Yang dikerjakan |
|---|---|
| `database/migrations/2026_12_10_000001_add_role_to_users_table.php` | Kolom `role` enum (`user`,`creator`) **default `user`** |
| `app/Models/User.php` | `$attributes = ['role' => 'user']`; `role` **tidak ada di `$fillable`** → mustahil di-set dari request |
| `app/Http/Requests/RegisterRequest.php` | Register tidak pernah menerima role |
| `app/Http/Middleware/EnsureUserHasRole.php` | `handle()` → role tidak cocok → **403** (pesan Indonesia) |
| `bootstrap/app.php` | Alias middleware `role` |
| `database/seeders/DatabaseSeeder.php` (baris 28–33) | Akun creator **hanya dari seeder**: `creator@flipplay.test` |

**Aturan:** 2 role (`user` default, `creator`); kirim `"role":"creator"` saat register → **tetap `user`**
**Uji:** folder Postman **7** (role diabaikan) & **12** (role user → 403) ✅

---

## 4. 🎬 Creator Studio

| File | Yang dikerjakan |
|---|---|
| `app/Http/Controllers/StudioMediaController.php` | CRUD penuh: `index()` 26, `show()` 44, `store()` 54, `update()` 73, `destroy()` 97 |
| `app/Http/Requests/StudioStoreMediaRequest.php` | Validasi create studio (extends Modul 4 + aturan thumbnail) |
| `app/Http/Requests/StudioUpdateMediaRequest.php` | Validasi update studio + aturan thumbnail |
| `routes/api.php` (baris 62–64) | `Route::name('studio.')->prefix('studio')->middleware(['auth:api','role:creator'])` + `apiResource` |

**Endpoint:** `GET|POST /api/studio/media`, `GET|PUT|DELETE /api/studio/media/{id}`
**Akses:** role `creator` → lolos; role `user` → **403**; tanpa token → **401**; id tidak ada → **404**
**Uji:** folder Postman **10** (CRUD) & **12** (penolakan) ✅

---

## 5. 📁 File Upload

| File | Yang dikerjakan |
|---|---|
| `database/migrations/2026_12_10_000002_add_thumbnail_to_media_table.php` | Kolom `thumbnail` (nullable) pada tabel `media` |
| `app/Http/Requests/StudioStoreMediaRequest.php` | Aturan file: `image\|mimes:jpeg,png,jpg,webp\|max:2048` + pesan 422 Indonesia |
| `app/Http/Controllers/StudioMediaController.php` | `store()` simpan ke disk `public`; `update()` ganti (hapus file lama); `destroy()` hapus file |
| `app/Http/Resources/MediaResource.php` | Respons mengembalikan **URL publik** (`url('storage/'.$thumbnail)`) |
| `app/Models/Media.php` | `thumbnail` masuk `$fillable` |
| `php artisan storage:link` | Junction `public/storage` → `storage/app/public` (sudah dijalankan) |

**Alur:** file → `storage/app/public/thumbnails/<nama-acak>.jpg` → path di kolom `media.thumbnail` → respons berisi URL `http://127.0.0.1:8000/storage/thumbnails/...`
**Uji:** folder Postman **11** — gambar valid → 201 + URL; **GET URL → 200 image**; `.txt` → 422; 4,5 MB → 422 ✅
**Catatan:** update file pakai **POST + field `_method=PUT`** (method spoofing — PHP tidak mem-parse multipart untuk PUT).

---

## 6. 🧪 Pengujian Postman

| File | Yang dikerjakan |
|---|---|
| `postman/FlipPlay.postman_collection.json` | **12 folder, 60 request, 39 test script otomatis** (`pm.test`) |
| `postman/files/valid.png` | File uji **valid** (harus 201) |
| `postman/files/invalid.txt` | Uji **tipe salah** (harus 422) |
| `postman/files/large.png` | Uji **ukuran 4,5 MB > 2 MB** (harus 422) |

**Cara menjalankan:** Postman → Import → klik koleksi → **▶ Run → Run Collection** (urut — folder saling membutuhkan token)
**Alternatif CLI:** `npx newman run postman/FlipPlay.postman_collection.json`

**Hasil verifikasi terakhir:**

| Metrik | Hasil |
|---|---|
| Request dieksekusi | **60** (21 Modul 4 + 39 Modul 5) |
| Test script/assertion lulus | **39 / 39** |
| Gagal | **0** |

---

## Ringkasan Cepat

| # | Ketentuan | Bukti Utama | Folder Postman |
|---|---|---|---|
| 1 | Autentikasi JWT | Login → token; logout → token mati 401 | 7, 8, 9 |
| 2 | Middleware & proteksi route | Tanpa token → 401; 3 kelompok route jelas | 9, 12 |
| 3 | RBAC | Role dari seeder; register tetap `user`; user → 403 | 7, 12 |
| 4 | Creator Studio | CRUD penuh hanya untuk creator | 10, 12 |
| 5 | File upload | Tervalidasi (tipe/ukuran), URL publik bisa dibuka | 11 |
| 6 | Pengujian Postman | 60 request / 39 assertion / **0 gagal** | 1–12 |

**Akun uji:** `creator@flipplay.test` / `password` · `user@flipplay.test` / `password`
