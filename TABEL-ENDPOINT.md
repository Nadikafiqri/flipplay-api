# Tabel Endpoint & Body — FlipPlay REST API

Base URL: `http://127.0.0.1:8000`
Semua request: header `Accept: application/json`
Body POST/PUT/PATCH: tab Body → raw → JSON

**Endpoint bertanda 🔒 membutuhkan header:** `Authorization: Bearer <token>` (token dari `POST /api/auth/login`)

---

## 1. Endpoint Lengkap

### A. Public (tanpa token)

| # | Method | Endpoint | Fungsi | Body | Sukses | Gagal |
|---|---|---|---|---|---|---|
| 1 | GET | `/api/media` | Daftar media (+ `?search=`, `?type=`) | – | 200 | – |
| 2 | GET | `/api/media/{id}` | Detail media + relasi users | – | 200 | 404 |
| 3 | POST | `/api/media` | Tambah media | JSON (wajib) | **201** | 422 |
| 4 | PUT | `/api/media/{id}` | Ubah media (lengkap) | JSON | 200 | 422/404 |
| 5 | PATCH | `/api/media/{id}` | Ubah media (sebagian) | JSON | 200 | 422/404 |
| 6 | DELETE | `/api/media/{id}` | Hapus media | – | **204** | 404 |
| 7 | GET | `/api/users` | Daftar user + koleksinya | – | 200 | – |
| 8 | GET | `/api/users/{id}/media` | Koleksi media milik user | – | 200 | 404 |
| 9 | POST | `/api/users/{id}/media/{id}` | Tambah media ke koleksi | `{}` | **201** | 422/404 |
| 10 | DELETE | `/api/users/{id}/media/{id}` | Hapus media dari koleksi | – | **204** | 404 |
| 11 | POST | `/api/auth/register` | Daftar akun (role selalu `user`) | JSON | **201** | 422 |
| 12 | POST | `/api/auth/login` | Login → token JWT | JSON | **200** | 401/422 |

### B. Protected — `auth:api` (token wajib)

| # | Method | Endpoint | Fungsi | Body | Sukses | Gagal |
|---|---|---|---|---|---|---|
| 13 🔒 | POST | `/api/auth/logout` | Blacklist token aktif | – | **200** | 401 |
| 14 🔒 | GET | `/api/auth/me` | Profil dari token | – | 200 | 401 |

### C. Creator Studio — `auth:api` + `role:creator` (hanya role creator)

| # | Method | Endpoint | Fungsi | Body | Sukses | Gagal |
|---|---|---|---|---|---|---|
| 15 🔒 | GET | `/api/studio/media` | Daftar konten studio | – | 200 | 401/403 |
| 16 🔒 | GET | `/api/studio/media/{id}` | Detail konten | – | 200 | 401/403/404 |
| 17 🔒 | POST | `/api/studio/media` | Tambah konten (+ thumbnail) | JSON / multipart | **201** | 401/403/422 |
| 18 🔒 | PUT | `/api/studio/media/{id}` | Ubah konten (+ thumbnail) | JSON / multipart | 200 | 401/403/422/404 |
| 19 🔒 | DELETE | `/api/studio/media/{id}` | Hapus konten (+ file thumbnail) | – | **204** | 401/403/404 |

> **RBAC:** tanpa token / token rusak → **401**; token valid tetapi role `user` → **403**; role `creator` → lolos.

---

## 2. Body tiap Method

### POST `/api/media` — tambah media

```json
{
  "title": "Hunter x Hunter",
  "type": "anime",
  "genre": "Adventure, Shounen",
  "year": 2011,
  "rating": 9.0,
  "episodes": 148,
  "studio": "Madhouse",
  "status": "completed"
}
```

- Wajib: `title`, `type`, `genre`, `year`, `rating`
- Opsional: `episodes`, `studio`, `chapters`, `volumes`, `author`, `network`, `country`, `status`
- `type`: anime | manga | drama | light_novel
- `status`: ongoing | completed | hiatus

### PUT `/api/media/{id}` — ubah lengkap

```json
{
  "title": "Attack on Titan: Final Season",
  "type": "anime",
  "genre": "Action, Dark Fantasy",
  "year": 2020,
  "rating": 9.2,
  "episodes": 89,
  "studio": "MAPPA",
  "status": "completed"
}
```

### PATCH `/api/media/{id}` — ubah sebagian

```json
{
  "rating": 9.3
}
```

### POST `/api/users/{userId}/media/{mediaId}` — tambah ke koleksi

```json
{}
```

### POST `/api/auth/register` — daftar (tanpa field role!)

```json
{
  "name": "Member Baru",
  "email": "baru@flipplay.test",
  "password": "rahasia123"
}
```

- Wajib: `name`, `email` (unik), `password` (min 8)
- Field `role` **diabaikan** — selalu menghasilkan `role: "user"`

### POST `/api/auth/login` — login

```json
{
  "email": "creator@flipplay.test",
  "password": "password"
}
```

Respons `200`:

```json
{
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "user": { "id": 4, "name": "Creator FlipPlay", "email": "creator@flipplay.test", "role": "creator" }
}
```

### POST `/api/studio/media` — tambah konten + thumbnail (multipart)

Tab Body → **form-data**, header `Authorization: Bearer <token creator>`:

| Key | Nilai |
|---|---|
| `title` | `Studio Baru` |
| `type` | `anime` |
| `genre` | `Action` |
| `year` | `2026` |
| `rating` | `9.0` |
| `thumbnail` | **File** (jpeg/png/webp, maks 2 MB) — opsional |

> Thumbnail juga bisa dikirim saat **update**: gunakan **POST** ke `/api/studio/media/{id}` dengan field `_method` = `PUT` (method spoofing — PHP tidak mem-parse multipart untuk metode PUT).

### DELETE — tanpa body

```
(kosongkan Body)
```

---

## 3. Tabel Status Code

| Code | Arti | Penyebab |
|---|---|---|
| 200 | OK | GET/PUT/PATCH/login/logout sukses |
| 201 | Created | POST media/koleksi/register/studio sukses |
| 204 | No Content | DELETE sukses |
| 401 | Unauthorized | tanpa token / token rusak / token kedaluwarsa / token sudah logout / login gagal |
| 403 | Forbidden | role `user` mengakses Creator Studio |
| 404 | Not Found | id tidak ada / bukan anggota koleksi |
| 422 | Unprocessable | validasi gagal (judul, rating, tipe/ukuran file, dsb.) |

---

## 4. Tabel Contoh Error

| Code | Skenario | Field | Pesan |
|---|---|---|---|
| 422 | Judul kosong | `title` | "Judul media wajib diisi." |
| 422 | Judul duplikat | `title` | "Judul media sudah ada di katalog FlipPlay." |
| 422 | Rating > 10 | `rating` | "Rating maksimal 10." |
| 422 | Tahun kosong | `year` | "Tahun rilis wajib diisi." |
| 422 | Type salah | `type` | "Jenis media harus anime, manga, drama, atau light_novel." |
| 422 | Attach dua kali | – | "Media '...' sudah ada di koleksi ...". |
| 422 | Email sudah terdaftar | `email` | "Email sudah terdaftar." |
| 422 | File `.txt` | `thumbnail` | "Thumbnail harus berupa file gambar." |
| 422 | File > 2 MB | `thumbnail` | "Ukuran thumbnail maksimal 2 MB." |
| 401 | Login password salah | `email`/`password` | "Email atau password salah." |
| 401 | Tanpa token (protected) | – | "Unauthenticated." |
| 401 | Token sudah logout | – | "Unauthenticated." |
| 403 | Role user ke Creator Studio | – | "Anda tidak memiliki akses ke resource ini." |
