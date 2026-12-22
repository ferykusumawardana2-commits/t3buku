# LAPORAN INTEGRASI API EKSTERNAL DAN HASIL SINKRONISASI DATA CRUD

**MKU221505 — Tugas T3**
Nama: `[ISI NAMA]` · NIM: `[ISI NIM]` · Program Studi Teknologi Informasi, Universitas Nurul Jadid · TA 2026/2027

> **Catatan draf:** bagian bertanda `[ISI ...]` wajib diisi dengan hasil kerja Anda sendiri
> (angka sinkronisasi, tangkapan layar Postman, link repositori). Jangan isi dengan angka
> karangan — ketentuan integritas akademik melarang fabrikasi log dan hasil.
> Simpan versi akhir sebagai `T3_MKU221505_NIM_Nama.pdf`.

---

## 1. Pendahuluan

### 1.1 Latar belakang
Aplikasi katalog buku lokal berbasis Laravel sudah memiliki CRUD untuk tabel `books`. Agar katalog
lebih lengkap tanpa input manual, aplikasi perlu mengambil data buku publik dari Open Library Search API
dan menggabungkannya dengan data lokal secara konsisten, dapat diaudit, dan tahan terhadap gangguan
jaringan maupun pembatasan laju (rate limit).

### 1.2 Tujuan
1. Mengintegrasikan Open Library Search API ke aplikasi Laravel melalui service class dan job.
2. Memetakan `work_key` Open Library ke `external_id` agar tidak terjadi duplikasi.
3. Menerapkan aturan konflik last-write-wins berbasis `synced_at`.
4. Menangani timeout dan HTTP 429 dengan retry + backoff, serta mencatat setiap proses di `sync_logs`.
5. Membuktikan konsistensi data melalui pengujian otomatis dan Postman.

### 1.3 Ruang lingkup
- Sumber: `GET https://openlibrary.org/search.json?q=<kata kunci>` (satu halaman hasil, limit 1–100).
- Sinkronisasi satu arah (Open Library → lokal). Data lokal tidak dikirim balik.
- Field yang disinkronkan: `key`, `title`, `author_name`, `first_publish_year`.
- Database: SQLite (dapat diganti MySQL/MariaDB).

### 1.4 Pertanyaan evaluasi
1. Apakah sinkronisasi berulang menghasilkan data tanpa duplikasi?
2. Apakah aturan last-write-wins memilih data yang benar ketika data lokal dan remote berbeda?
3. Apakah sistem tetap terkendali saat API mengembalikan HTTP 429 atau timeout, dan apakah kegagalannya tercatat?
4. Apakah endpoint lokal mengikuti konvensi RESTful dan kode status HTTP yang tepat?

---

## 2. Arsitektur dan Rancangan Integrasi

### 2.1 Dokumentasi endpoint eksternal
| Aspek | Nilai |
|---|---|
| Endpoint | `GET https://openlibrary.org/search.json` |
| Parameter | `q` (kata kunci, wajib), `fields=key,title,author_name,first_publish_year` (membatasi field), `limit` (jumlah dokumen) |
| Header | `Accept: application/json`, `User-Agent: T3-BookCatalog/1.0 (Laravel)` |
| Format respons | `{"numFound": n, "start": 0, "docs": [{"key": "/works/OL…W", "title": "…", "author_name": ["…"], "first_publish_year": 2019}]}` |
| Batas laju | Open Library meminta klien otomatis tidak membanjiri server; bila terlampaui server mengembalikan **HTTP 429**. Aplikasi membatasi pemicu sinkronisasi 5×/menit/IP dan melakukan backoff saat 429. |

Contoh respons nyata (diambil 21 Des 2026, `limit=3`) — `[GANTI dengan respons dari Postman Anda]`:
```json
{"numFound":60,"docs":[
 {"author_name":["Sanjib Sinha"],"first_publish_year":2019,"key":"/works/OL22070359W","title":"Beginning Laravel"}
]}
```

### 2.2 Diagram alur
```mermaid
flowchart TD
    A[Pemicu: Web / API POST /api/sync-logs / artisan books:sync] --> B[Buat SyncLog status=pending]
    B --> C[SyncBooksJob<br/>dispatchSync atau queue]
    C --> D[BookSyncService::run<br/>status=running, started_at]
    D --> E[OpenLibraryClient::search]
    E -->|200| F[Parse docs]
    E -->|429 / 5xx / timeout| G{attempt < 3?}
    G -->|ya| H[Tunggu Retry-After / backoff 1s,2s,4s] --> E
    G -->|tidak| X[status=failed<br/>error_message, http_status, attempts]
    E -->|4xx lain| X
    F --> I[Untuk tiap doc: map key→external_id]
    I --> J{external_id ada?}
    J -->|tidak| K[INSERT, inserted++]
    J -->|ya| L{synced_at lokal > waktu remote?}
    L -->|ya| M[SKIP: lokal menang, skipped++]
    L -->|tidak| N{isi berubah?}
    N -->|ya| O[UPDATE, updated++]
    N -->|tidak| M
    K & M & O --> P[Commit transaksi DB<br/>status=success, finished_at, total_*]
```

### 2.3 Komponen
| Komponen | File | Tanggung jawab |
|---|---|---|
| Model | `app/Models/Book.php`, `app/Models/SyncLog.php` | `SyncLog hasMany Book`, `Book belongsTo SyncLog` |
| Service HTTP | `app/Services/OpenLibraryClient.php` | request, timeout, retry/backoff 429/5xx, parsing JSON |
| Service sinkronisasi | `app/Services/BookSyncService.php` | pemetaan field, insert/update, last-write-wins, penulisan log |
| Job | `app/Jobs/SyncBooksJob.php` | menjalankan sinkronisasi (langsung/antrean), `WithoutOverlapping` |
| Command | `app/Console/Commands/SyncBooksCommand.php` | `php artisan books:sync {q} --limit= --queue` |
| Controller API | `app/Http/Controllers/Api/*` | REST `books`, `sync-logs`, `reports/summary` |
| Controller Web + Blade | `app/Http/Controllers/*`, `resources/views/*` | CRUD, halaman sinkronisasi, laporan |

### 2.4 Pemetaan field
| Open Library (`docs[]`) | Tabel `books` | Transformasi |
|---|---|---|
| `key` (`/works/OL…W`) | `external_id` | kunci sinkronisasi, UNIQUE |
| `title` | `title` | trim, maks 255 |
| `author_name` (array) | `author_name` | digabung `", "`, null jika kosong |
| `first_publish_year` | `first_publish_year` | integer atau null |
| — (waktu data diambil) | `synced_at` | `now()` setelah respons diterima |
| — | `sync_log_id` | id log yang terakhir membuat/mengubah baris |

Dokumen tanpa `key` atau `title` dilewati dan dicatat di `error_message`.

### 2.5 Skema tabel
- `books`: `id, external_id (unique, nullable), title, author_name, first_publish_year, synced_at, sync_log_id (FK → sync_logs, null on delete), created_at, updated_at`
- `sync_logs`: `id, query, status, started_at, finished_at, total_fetched, total_inserted, total_updated, total_skipped, attempts, http_status, error_message, created_at, updated_at`

---

## 3. Implementasi Sinkronisasi CRUD

### 3.1 Kode inti — pemetaan dan upsert
Lihat `BookSyncService::apply()` dan `BookSyncService::map()`. Seluruh penulisan buku dalam satu proses
dibungkus `DB::transaction` sehingga log dan data tetap konsisten bila terjadi error di tengah jalan.
`[TEMPEL potongan kode yang Anda jelaskan]`

### 3.2 Penanganan konflik (last-write-wins)
- Waktu data remote = saat respons Open Library diterima (`$remoteSyncedAt`).
- Setiap simpan dari CRUD lokal (web maupun API) mengisi `synced_at = now()` (`BookRequest::bookData()`).
- Jika `books.synced_at > $remoteSyncedAt` → data lokal lebih baru, **dipertahankan** (skip).
- Jika lebih lama → field di-`fill()`; bila `isDirty()` maka disimpan (update), bila tidak → skip.

### 3.3 Log transaksi
Setiap proses membuat satu baris `sync_logs` sebelum request dikirim (status `pending` → `running` →
`success`/`failed`). Yang dicatat: waktu mulai/selesai, jumlah fetched/inserted/updated/skipped, jumlah
percobaan HTTP, status HTTP terakhir, dan pesan error termasuk cuplikan body respons (maks 500 karakter).

### 3.4 Mekanisme retry
- Timeout: `timeout(10)` dan `connectTimeout(5)`; `ConnectionException` diulang.
- HTTP 429 dan 5xx: diulang maksimal 3 percobaan. Delay = header `Retry-After` (detik) bila ada, jika tidak
  exponential backoff `1000 ms × 2^(n-1)`, maksimal 30 s.
- HTTP 4xx lain (mis. 400): tidak diulang karena tidak akan berubah.
- Pemicu dibatasi `throttle:sync` (5 POST/menit/IP) agar aplikasi sendiri tidak menyebabkan 429.
- `WithoutOverlapping` pada job mencegah dua sinkronisasi menulis bersamaan.

---

## 4. Hasil Pengujian

### 4.1 Pengujian otomatis (PHPUnit, `php artisan test`)
API eksternal disimulasikan dengan `Http::fake()` agar skenario 429/timeout dapat diulang.
`[JALANKAN sendiri dan tempel tangkapan layar hasil php artisan test]`

| No | Kasus uji | Harapan | Status |
|---|---|---|---|
| 1 | Sinkronisasi pertama | 2 data baru, log success | `[Lolos/Gagal]` |
| 2 | Sinkronisasi ulang, 1 judul berubah | 0 baru, 1 update, 1 skip, total buku tetap 2 | |
| 3 | Lokal lebih baru dari remote | data lokal dipertahankan (skip) | |
| 4 | Lokal lebih lama dari remote | data remote menggantikan (update) | |
| 5 | 429, 429, lalu 200 | success, attempts=3, delay 2 s (Retry-After) & 2 s | |
| 6 | 429 terus-menerus | HTTP 502, status failed, error berisi "HTTP 429" | |
| 7 | Timeout terus-menerus | status failed, attempts=3, error berisi "Timeout" | |
| 8 | HTTP 400 | tidak di-retry (1 request) | |
| 9 | Dokumen tanpa key | dilewati, tercatat | |
| 10 | Relasi hasMany/belongsTo | log memuat 2 buku | |
| 11 | Validasi sinkronisasi (q terlalu pendek, limit 500) | 422 | |
| 12 | Command `books:sync` | sukses | |
| 13–17 | CRUD API (list/filter, create, validasi & duplikat external_id, show/update/delete, laporan) | 200/201/204/404/422 | |
| 18–20 | Halaman web, alur CRUD web, ekspor CSV | 200/redirect | |

### 4.2 Pengujian Postman
Impor `docs/postman/T3_Katalog_Buku.postman_collection.json`, jalankan dengan Collection Runner, lalu
ekspor hasilnya.

| No | Request | Harapan | Hasil aktual | Status |
|---|---|---|---|---|
| 1 | GET Open Library search.json?q=laravel | 200, `docs[]` | `[ISI]` | |
| 2 | POST /api/books | 201 | | |
| 3 | POST /api/books (invalid) | 422 | | |
| 4 | GET /api/books | 200 + meta | | |
| 5 | GET /api/books/{id} | 200 | | |
| 6 | PATCH /api/books/{id} | 200 | | |
| 7 | DELETE /api/books/{id} | 204 | | |
| 8 | GET /api/books/{id} setelah hapus | 404 | | |
| 9 | POST /api/sync-logs | 201, success | | |
| 10 | POST /api/sync-logs (ulang) | 201, inserted=0 | | |
| 11 | POST /api/sync-logs (invalid) | 422 | | |
| 12 | GET /api/sync-logs, /{id} | 200 | | |
| 13 | GET /api/reports/summary | 200, duplikat=0 | | |

`[TEMPEL tangkapan layar Postman: request, response JSON, dan hasil Runner]`

### 4.3 Hasil sinkronisasi nyata
`[ISI dari menu Laporan atau tabel sync_logs milik Anda — contoh kolom:]`

| # | q | Fetched | Inserted | Updated | Skipped | Attempts | HTTP | Durasi |
|---|---|---|---|---|---|---|---|---|
| | | | | | | | | |

---

## 5. Evaluasi

### 5.1 Konsistensi data
- `external_id` UNIQUE di database + pencarian berdasarkan `external_id` sebelum insert → duplikasi dicegah
  di dua lapis. Laporan menampilkan indikator "Duplikat external_id" (harus 0).
- Sinkronisasi ulang dengan kata kunci sama seharusnya menghasilkan `inserted = 0`. `[BUKTIKAN dengan data Anda]`
- Invarian `total_fetched = total_inserted + total_updated + total_skipped` diperiksa di Postman.

### 5.2 Risiko kegagalan
| Risiko | Dampak | Mitigasi |
|---|---|---|
| Rate limit (429) | sinkronisasi gagal | backoff + Retry-After, throttle pemicu |
| Timeout / jaringan putus | proses menggantung | timeout 10 s, retry, status failed tercatat |
| Perubahan format JSON | data rusak | validasi field `docs`, dokumen tidak valid dilewati |
| Sinkronisasi paralel | race condition insert | `WithoutOverlapping` + constraint UNIQUE |
| Error di tengah batch | data setengah tersimpan | `DB::transaction` |
| Edit lokal tertimpa | perubahan pengguna hilang | last-write-wins: edit lokal setelah pengambilan data dipertahankan; edit lokal sebelum sinkronisasi berikutnya *akan* tertimpa (konsekuensi aturan) |
| CSV injection saat ekspor | formula Excel berbahaya | nilai berawalan `= + - @` diberi prefiks `'` |

### 5.3 Keterbatasan dan perbaikan
- Hanya halaman pertama hasil pencarian yang diambil (paginasi `page`/`offset` belum dipakai).
- Open Library tidak menyediakan waktu modifikasi per dokumen, sehingga "waktu remote" diwakili waktu pengambilan.
- API lokal belum memakai autentikasi (cukup untuk lingkungan lab; untuk produksi tambahkan Sanctum).
- `[TULIS perbaikan yang benar-benar Anda lakukan selama pengerjaan, beserta commit terkait]`

---

## 6. Kesimpulan dan Lampiran

### 6.1 Kesimpulan
`[Jawab pertanyaan evaluasi 1–4 berdasarkan data pengujian Anda]`

### 6.2 Lampiran
- Repositori Git: `[ISI LINK]` — minimal 5 commit bermakna, misalnya:
  1. `feat: skema books & sync_logs + model relasi`
  2. `feat: CRUD buku (web & REST API) dengan validasi`
  3. `feat: OpenLibraryClient dengan timeout dan retry 429`
  4. `feat: BookSyncService, SyncBooksJob, command books:sync, last-write-wins`
  5. `feat: halaman laporan, ekspor CSV, koleksi Postman`
  6. `test: pengujian sinkronisasi dan API`
- Koleksi Postman + hasil Runner (JSON ekspor).
- Contoh respons JSON Open Library.

### 6.3 Deklarasi penggunaan AI
Saya menyatakan bahwa dalam pengerjaan tugas ini saya menggunakan AI generatif (Claude, Anthropic) untuk:
`[jelaskan dengan jujur, mis. pembuatan kerangka kode, penjelasan konsep, debugging, penyusunan draf laporan]`.
Seluruh pengujian, log Postman, commit Git, dan data hasil sinkronisasi dijalankan sendiri oleh saya.
Log prompt terlampir. `[LAMPIRKAN log prompt]`

Tanda tangan: ____________ Tanggal: ____________
