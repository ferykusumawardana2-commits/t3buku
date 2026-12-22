# Katalog Buku Lokal + Sinkronisasi Open Library (Tugas T3 MKU221505)

Aplikasi Laravel untuk mengelola katalog buku lokal (CRUD) dan menyinkronkan data dari
[Open Library Search API](https://openlibrary.org/dev/docs/api/search), lengkap dengan log
transaksi (`sync_logs`), penanganan konflik last-write-wins, retry/backoff untuk HTTP 429 & timeout,
serta halaman laporan (cetak/PDF dan CSV).

## Kebutuhan
- PHP 8.3+ (ekstensi `pdo_sqlite`, `curl`, `mbstring`), Composer
- SQLite (default) — atau MySQL/MariaDB dengan mengubah `DB_*` di `.env`

## Instalasi
```bash
composer install
cp .env.example .env        # lewati jika .env sudah ada
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve           # http://localhost:8000
```

## Menjalankan sinkronisasi
| Cara | Perintah |
|---|---|
| Web | menu **Sinkronisasi** → isi kata kunci → *Jalankan Sinkronisasi* |
| CLI | `php artisan books:sync laravel --limit=50` |
| API | `POST /api/sync-logs` body `{"q":"laravel","limit":50}` |
| Antrean | tambahkan `"async": true` / `--queue`, lalu `php artisan queue:work` |

## Endpoint REST API
| Method | URI | Keterangan | Status |
|---|---|---|---|
| GET | `/api/books?q=&source=external\|local&per_page=` | daftar buku (paginasi) | 200 |
| POST | `/api/books` | tambah buku | 201 / 422 |
| GET | `/api/books/{id}` | detail (+ relasi `sync_log`) | 200 / 404 |
| PUT/PATCH | `/api/books/{id}` | ubah buku | 200 / 422 |
| DELETE | `/api/books/{id}` | hapus buku | 204 |
| GET | `/api/sync-logs?status=` | daftar log sinkronisasi | 200 |
| POST | `/api/sync-logs` | jalankan sinkronisasi | 201 / 202 (async) / 502 (API eksternal gagal) / 422 / 429 |
| GET | `/api/sync-logs/{id}` | detail log + buku yang disentuh | 200 |
| GET | `/api/reports/summary?from=&to=` | ringkasan laporan (JSON) | 200 |

Kirim header `Accept: application/json`. Koleksi Postman: `docs/postman/T3_Katalog_Buku.postman_collection.json`.

## Rancangan singkat
- **Tabel `books`**: `id, external_id (unique), title, author_name, first_publish_year, synced_at, sync_log_id`
- **Tabel `sync_logs`**: `id, query, status, started_at, finished_at, total_fetched, total_inserted, total_updated, total_skipped, attempts, http_status, error_message`
- **Relasi**: `SyncLog hasMany Book`, `Book belongsTo SyncLog` (sinkronisasi terakhir yang menyentuh buku)
- **Pemetaan**: `key → external_id`, `title → title`, `author_name[] → author_name` (digabung koma), `first_publish_year → first_publish_year`
- **Konflik (last-write-wins)**: bila `synced_at` lokal lebih baru dari waktu data remote diambil → data lokal dipertahankan; bila lebih lama dan isinya berbeda → diperbarui; isi sama → dilewati. Setiap simpan dari CRUD lokal mengisi `synced_at = now()`.
- **Retry**: timeout, HTTP 429, dan 5xx diulang maksimal 3× dengan exponential backoff (1 s, 2 s, 4 s…) atau sesuai header `Retry-After`. Error 4xx lain langsung gagal. Semua error tercatat di `sync_logs.error_message`.
- **Pembatasan**: pemicu sinkronisasi (`POST`) dibatasi 5×/menit per IP.

File inti:
- `app/Services/OpenLibraryClient.php` — klien HTTP, timeout, retry/backoff
- `app/Services/BookSyncService.php` — pemetaan field, insert/update, last-write-wins, log
- `app/Jobs/SyncBooksJob.php` — job sinkronisasi (sync atau queue, tanpa tumpang tindih)
- `app/Console/Commands/SyncBooksCommand.php` — perintah `books:sync`
- `app/Services/ReportService.php` + `resources/views/reports/index.blade.php` — laporan

## Pengujian
```bash
php artisan test
```
Tes memakai `Http::fake()` (tanpa memanggil internet) untuk: insert, tanpa duplikasi, update,
last-write-wins dua arah, HTTP 429 + backoff, 429 permanen, timeout, 4xx tanpa retry, dokumen tidak valid,
relasi hasMany/belongsTo, validasi, CRUD API, halaman web, dan ekspor CSV.
