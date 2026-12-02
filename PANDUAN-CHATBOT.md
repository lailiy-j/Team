# Panduan AI Chatbot — Abadi Makmur

Implementasi modul **M-04 AI Chatbot** sesuai SDD & SRS (FR-14 – FR-22, NFR-02, NFR-20, NFR-27).
Pendekatan: **rule-based dulu**, **LLM hanya sebagai fallback**.

```
Pesan pelanggan
   │
   ▼
IntentMatcher (kata kunci di config/chatbot.php)
   ├─ CHEAP / EXPENSIVE / BEST_SELLER ─► RecommendationService (query DB) ─► kartu produk   [rule]
   ├─ PRINT_FORM ──────────────────────► PrintFormFlow ─► formulir cetak di chat            [rule]
   ├─ ORDER_HELP / GREETING ───────────► templat jawaban                                    [rule]
   └─ UNKNOWN ─► PromptBuilder (≤30 produk) ─► LlmClient ─► validasi product_ids            [llm]
                    └─ gagal / timeout 10 dtk / API key kosong ─► jawaban cadangan + menu   [fallback]
```

---

> **Memakai paket `team-fe-lengkap`?** Bagian 2 dan langkah 3.2–3.3 di bawah **sudah dikerjakan**
> (file sudah di tempatnya, route & jadwal sudah ditambahkan). Cukup lakukan 3.1, 3.4, dan 3.5.

## 1. Yang harus disiapkan

| No | Yang disiapkan | Keterangan |
|---|---|---|
| 1 | **Project Laravel 12** (branch `frontend`) | PHP ≥ 8.2, sudah jalan dengan `npm run dev` + `php artisan serve` |
| 2 | **Database** | Lokal: SQLite bawaan Laravel sudah cukup. Produksi: **Supabase PostgreSQL** (sesuai SRS) |
| 3 | **API key LLM** | Default **Groq** (gratis, ada batas pemakaian). Daftar di console.groq.com → *API Keys* → *Create API Key* |
| 4 | **Data katalog** | Kategori (+ kata kunci) & produk. Untuk uji coba sudah ada seeder |
| 5 | (Nanti, tim BE) Endpoint keranjang & cetak | Lihat bagian 6 — tanpa ini chatbot tetap jalan, tombolnya saja yang menampilkan pesan "belum tersambung" |

> **API key itu rahasia.** Simpan hanya di `.env` (tidak ikut ke GitHub). Jangan ditulis di kode, di file JS, atau di grup chat.

Tanpa API key pun chatbot **tetap berfungsi**: semua menu rule-based jalan, pertanyaan bebas dijawab dengan pesan cadangan + menu pilihan (NFR-20).

---

## 2. Isi paket & tujuan salin

| File di paket | Salin ke project `team-fe/` |
|---|---|
| `config/chatbot.php` | `config/` |
| `app/Enums/Intent.php` | `app/Enums/` (buat folder `Enums` kalau belum ada) |
| `app/Models/ChatSession.php`, `ChatMessage.php` | `app/Models/` |
| `app/Models/Category.php`, `Product.php` | `app/Models/` — **lewati kalau tim BE sudah punya** |
| `app/Services/Chatbot/*` (8 file) | `app/Services/Chatbot/` |
| `app/Http/Controllers/ChatbotController.php` | `app/Http/Controllers/` |
| `app/Console/Commands/PurgeOldChatLogs.php` | `app/Console/Commands/` |
| `database/migrations/*` (4 file) | `database/migrations/` |
| `database/seeders/ChatbotCatalogSeeder.php` | `database/seeders/` |
| `resources/js/chatbot.js` | `resources/js/` |
| `resources/js/app.js` | `resources/js/` (timpa — isinya hanya tambah 3 baris) |
| `resources/views/pages/user/chatbot.blade.php` | `resources/views/pages/user/` (timpa) |
| `tests/Unit/ChatbotRulesTest.php` | `tests/Unit/` |
| `routes/chatbot-routes.php` | **jangan disalin** — isinya ditempel ke `routes/web.php` (langkah 3.2) |
| `env-chatbot.example` | **jangan disalin** — isinya ditempel ke `.env` (langkah 3.1) |

---

## 3. Langkah pemasangan

### 3.1 Isi `.env`
Tempel isi `env-chatbot.example` ke bagian bawah file `.env`, lalu isi `LLM_API_KEY=` dengan API key Groq.
Tempel juga ke `.env.example` **tanpa** API key-nya, supaya teman satu tim tahu variabel apa saja yang perlu diisi.

### 3.2 Tambahkan route
Buka `routes/web.php`:
1. Di paling atas, di bawah `use Illuminate\Support\Facades\Route;`, tambahkan:
   ```php
   use App\Http\Controllers\ChatbotController;
   ```
2. Di paling bawah, tempel blok `Route::prefix('chatbot')...` dari `routes/chatbot-routes.php`.

Route `/tanya-ai` yang lama **tetap dipakai** (halaman), jangan dihapus.

### 3.3 Jadwalkan penghapusan log 90 hari (UU PDP)
Buka `routes/console.php`, tambahkan di bawah:
```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('chatbot:purge')->daily();
```

### 3.4 Jalankan perintah
```bash
php artisan migrate
php artisan db:seed --class=ChatbotCatalogSeeder
php artisan config:clear
```
Lalu jalankan seperti biasa di dua terminal: `npm run dev` dan `php artisan serve`.

### 3.5 Coba
Buka `http://127.0.0.1:8000/tanya-ai`.

---

## 4. Skenario uji (checklist UAT)

| # | Ketik / klik | Hasil yang diharapkan | Source |
|---|---|---|---|
| 1 | Buka halaman | Sapaan + 5 tombol quick reply | rule |
| 2 | Klik **Rekomendasi Termurah** | Maks. 5 produk termurah yang stoknya > 0 (FR-15) | rule |
| 3 | `buku tulis yang murah` | Hanya produk kategori Buku & Kertas | rule |
| 4 | `pulpen yang premium` | Alat tulis harga tertinggi (FR-16) | rule |
| 5 | Klik **Best Seller** | Produk ditandai best seller + terlaris (FR-17) | rule |
| 6 | `pulpen termurh` (salah ketik) | Tetap dikenali sebagai "murah" | rule |
| 7 | `cara pesan gimana?` | Langkah pesan → QRIS → Order ID → pick-up | rule |
| 8 | Klik **Ajukan Cetak Dokumen** (belum login) | Diminta login + tombol Masuk | rule |
| 9 | Ikon 📎 → pilih PDF (sudah login) | Formulir cetak muncul, berkas sudah terisi, estimasi dihitung | rule |
| 10 | `ada stabilo warna kuning?` | Jawaban natural + kartu produk yang ADA di database (FR-18, FR-19) | llm |
| 11 | `siapa presiden indonesia?` | Ditolak sopan + diarahkan ke menu (FR-20) | llm |
| 12 | Kosongkan `LLM_API_KEY` lalu ulangi #10 | Produk kategori Alat Tulis + menu, tanpa error (NFR-20) | fallback |
| 13 | Kirim > 20 pesan dalam 1 menit | Pesan "terlalu cepat" (HTTP 429) | — |
| 14 | Refresh halaman | Percakapan tetap ada | — |
| 15 | Login → chat → **+ Chat Baru** | Percakapan lama muncul di sidebar Riwayat, bisa dibuka lagi | — |

Uji otomatis aturan (tanpa database & tanpa API):
```bash
php artisan test --filter=ChatbotRulesTest
```

Cek log percakapan & sumber jawaban (untuk evaluasi aturan):
```bash
php artisan tinker
>>> App\Models\ChatMessage::latest('id')->take(10)->get(['sender','message','intent','source'])
```
Kalau LLM gagal, alasannya tercatat di `storage/logs/laravel.log` dengan kata kunci `chatbot.llm_failed`.

---

## 5. Mengubah perilaku chatbot (tanpa ubah kode — NFR-27)

Semua ada di **`config/chatbot.php`**:

| Mau mengubah | Bagian |
|---|---|
| Kata kunci intent (mis. tambah "hemat banget") | `intents` |
| Frasa yang disamakan (mis. "paling laku" → "laris") | `synonyms` |
| Teks jawaban | `templates` |
| Tombol quick reply | `quick_replies` |
| Aturan & gaya bahasa LLM | `system_prompt` |
| Jumlah produk per jawaban, retensi log | `max_products`, `retention_days` |
| Tarif cetak cadangan | `print.fallback_rates` (dipakai selama tabel `print_rates` belum ada) |

Kata kunci **kategori** (mis. "bolpen" → Alat Tulis) diatur di kolom `categories.keywords` di database, dipisah koma.

Setelah mengubah: `php artisan config:clear` (lokal) atau `php artisan config:cache` (server). Daftar kategori di-cache 10 menit; untuk langsung menerapkan: `php artisan cache:clear`.

**Ganti penyedia LLM** cukup ubah `.env` (semua memakai format OpenAI *chat completions*):

| Penyedia | `LLM_API_URL` | `LLM_MODEL` (contoh) |
|---|---|---|
| Groq (default) | `https://api.groq.com/openai/v1/chat/completions` | `openai/gpt-oss-120b` |
| Google Gemini | `https://generativelanguage.googleapis.com/v1beta/openai/chat/completions` | cek nama model terbaru di dokumentasi Gemini |
| OpenAI | `https://api.openai.com/v1/chat/completions` | cek dokumentasi OpenAI |

Kalau penyedia menolak parameter `response_format`, set `LLM_JSON_MODE=false`; jawaban tetap dibaca dengan aman.

---

## 6. Kontrak dengan modul lain (untuk tim BE)

Chatbot **tidak menyimpan keranjang atau berkas cetak sendiri**. Tombol di chat memanggil endpoint modul lain, sama seperti halaman web:

**M-05 Keranjang — `POST /keranjang/items`** (auth)
- Body JSON: `{ "product_id": 6, "quantity": 1 }`, header `X-CSRF-TOKEN`.
- Balasan: `2xx` = berhasil; `401` = belum login (chat menampilkan tombol Masuk); `422` = `{ "message": "Stok tidak cukup" }`.

**M-06 Layanan Cetak — `POST /cetak`** (auth, multipart)
- Field: `file`, `print_rate_id`, `page_range` (kosong = semua), `total_pages` (wajib untuk non-PDF), `copies`, `notes`.
- Balasan saat header `Accept: application/json`: `201` + `{ "estimated_cost": 9600 }`; `422` = galat validasi standar Laravel (`errors`); `401` = belum login.
- Validasi & penghitungan biaya **final tetap di server** (PrintCostCalculator), estimasi di chat hanya tampilan.

URL keduanya bisa diubah di `config/chatbot.php` → `urls`.

---

## 7. Sesuai SDD — dan tambahan kecil

Sesuai SDD: struktur kelas (`ChatbotController`, `ChatbotService`, `IntentMatcher`, `RecommendationService`, `PromptBuilder`, `LlmClient`, `PrintFormFlow`), tabel `chat_sessions` & `chat_messages`, route `POST /chatbot/message` + `throttle:20,1`, intent & system prompt di Lampiran 9.4, temperature 0,3, maks. 30 produk di prompt, validasi `product_ids`, timeout 10 detik, log 90 hari, tidak ada data pribadi yang dikirim ke LLM.

Tambahan (perlu dicatat di revisi SDD):
1. Intent **GREETING** — sapaan dijawab rule-based supaya tidak memakan kuota LLM.
2. Kolom **`chat_messages.meta`** (JSON) — menyimpan ID produk supaya kartu produk muncul lagi saat riwayat dibuka (dengan harga terbaru).
3. Kolom **`products.is_best_seller`** — penanda manual admin (toggle di halaman Admin Katalog Produk), sesuai asumsi SRS "ditandai manual oleh admin selama data transaksi belum tersedia".
4. Route tambahan: `GET /chatbot/history`, `POST /chatbot/reset`, `POST /chatbot/sessions/{token}/open` (riwayat di sidebar).
5. Lampiran 📎 (saran dosen) — `POST /chatbot/lampiran`, intent **DOCUMENT_SEARCH**:
   - **PDF/DOCX** → pilihan *Cetak berkas ini* atau *Cari barang dari dokumen ini*. Pencarian membaca **teks** dokumen
     (mis. daftar belanja) lalu mencocokkan dengan nama produk & kata kunci kategori (`app/Services/Chatbot/DocumentSearch.php`).
   - **JPG/PNG** → hanya *Cetak*, disertai info batasan: chatbot belum bisa mengenali barang di dalam foto.
   - PDF hasil scan (tanpa teks) → diberi tahu tidak bisa dibaca, tetap bisa dicetak.
   - Tanpa AI pengenal gambar / LLM: isi dokumen tidak dikirim ke layanan luar dan berkas tidak disimpan di server.
     Yang dicatat di riwayat hanya nama berkas. Teks dibaca maks. 20 halaman / 20.000 karakter.
   - Teks jawaban bisa diubah di `config/chatbot.php` (`templates.ATTACH_*`).
