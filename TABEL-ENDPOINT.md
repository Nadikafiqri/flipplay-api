# Tabel Endpoint & Body — FlipPlay REST API

Base URL: `http://127.0.0.1:8000`
Semua request: header `Accept: application/json`
Body POST/PUT/PATCH: tab Body → raw → JSON

---

## 1. Endpoint Lengkap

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

### DELETE — tanpa body

```
(kosongkan Body)
```

---

## 3. Tabel Status Code

| Code | Arti | Penyebab |
|---|---|---|
| 200 | OK | GET/PUT/PATCH sukses |
| 201 | Created | POST media/koleksi sukses |
| 204 | No Content | DELETE sukses |
| 404 | Not Found | id tidak ada / bukan anggota koleksi |
| 422 | Unprocessable | validasi gagal (judul kosong, duplikat, rating > 10) |

---

## 4. Tabel Contoh Error 422

| Skenario | Field | Pesan |
|---|---|---|
| Judul kosong | `title` | "Judul media wajib diisi." |
| Judul duplikat | `title` | "Judul media sudah ada di katalog FlipPlay." |
| Rating > 10 | `rating` | "Rating maksimal 10." |
| Tahun kosong | `year` | "Tahun rilis wajib diisi." |
| Type salah | `type` | "Jenis media harus anime, manga, drama, atau light_novel." |
| Attach dua kali | – | "Media '...' sudah ada di koleksi ...". |
