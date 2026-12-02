# Teman Abadi Makmur — E-Commerce & AI Chatbot

Sistem e-commerce dan AI chatbot untuk digitalisasi **UMKM Abadi Makmur Tasikmalaya** (toko alat tulis & jasa cetak).
Pelanggan memesan produk atau cetak dokumen, membayar lewat **QRIS toko + unggah bukti**, lalu mengambil pesanan
di toko dengan **Order ID**. Computing Project — S-1 Informatika, Universitas Telkom.

| Bagian | Teknologi |
|---|---|
| Framework | Laravel 12 (PHP 8.2+) |
| Tampilan | Blade + Tailwind CSS + Vite, Vanilla JS |
| Database | Supabase (PostgreSQL) untuk tim · SQLite untuk develop lokal |
| AI Chatbot | Rule-based + LLM Groq (fallback) — lihat [PANDUAN-CHATBOT.md](PANDUAN-CHATBOT.md) |
| Email | SMTP Gmail (verifikasi email & reset kata sandi) |

---

## 1. Yang perlu disiapkan

- **PHP 8.2+** dengan ekstensi `pdo_sqlite`, `pdo_pgsql`, `fileinfo` aktif.
  Pengguna XAMPP: buka `php.ini`, hapus tanda `;` di depan `extension=pdo_pgsql` dan `extension=pgsql`.
- **Composer** dan **Node.js 20+** (npm).
- **Git**, akses ke repo ini.

Cek cepat: `php -m` harus memuat `pdo_pgsql` dan `pdo_sqlite`.

## 2. Instalasi pertama kali

```bash
git clone https://github.com/lailiy-j/Team.git
cd Team
git switch be                  # atau main setelah be digabung

composer install
npm install
npm run build                  # wajib: folder public/build tidak ikut Git

cp .env.example .env
php artisan key:generate
php artisan storage:link       # supaya foto produk hasil upload bisa tampil
```

Lalu pilih database (bagian 3), jalankan migrasi, dan nyalakan server:

```bash
php artisan serve              # buka http://127.0.0.1:8000
```

## 3. Database

### A. SQLite lokal (paling mudah untuk develop)
`.env.example` sudah memakai SQLite. Cukup:

```bash
php artisan migrate --seed     # jawab "yes" kalau ditanya membuat database.sqlite
```

Hasilnya: 6 kategori, 11 produk contoh, tarif cetak, dan akun admin lokal
`admin@abadimakmur.id` / `Admin@2024!` (**hanya untuk lokal**).

### B. Supabase (database bersama tim)
1. Minta isi `DB_*` ke ketua tim **lewat chat pribadi** (jangan di grup / GitHub).
2. Di `.env`: ubah `DB_CONNECTION=pgsql`, buka komentar baris `DB_*`, isi nilainya, dan set `DB_PERSISTENT=true`
   (server Supabase jauh, opsi ini mempercepat ±1 detik per halaman).
3. `php artisan config:clear`

> ⚠️ **Database Supabase dipakai bersama.**
> - **Jangan pernah** `migrate:fresh`, `migrate:rollback`, atau `db:wipe` ke Supabase tanpa kabar di grup — data semua orang terhapus.
> - Migrasi baru cukup `php artisan migrate` (aman, hanya menambah).
> - Seed admin ke Supabase **wajib** mengisi `ADMIN_EMAIL` & `ADMIN_PASSWORD`; tanpa itu seeder admin sengaja dilewati.
> - Setelah ada tabel baru, aktifkan RLS di Supabase → SQL Editor (lihat bagian 8).
> - Project Supabase gratis **dijeda otomatis** kalau tidak dipakai ±7 hari. Error `tenant/user ... not found` = buka dashboard Supabase → **Restore project**.

## 4. Isi `.env` lainnya

| Variabel | Untuk | Catatan |
|---|---|---|
| `MAIL_*` | Email verifikasi & reset sandi | Lokal: `MAIL_MAILER=log` (email ditulis ke `storage/logs/laravel.log`). Sungguhan: `smtp`, `smtp.gmail.com`, port `587`, **App Password** Gmail toko |
| `LLM_API_KEY` | Chatbot menjawab pertanyaan bebas | Key Groq dari console.groq.com. Kosong pun chatbot tetap jalan (menu rule-based) |
| `ALAMAT_TOKO`, `JAM_TOKO` | Tampil di checkout & nota | |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Akun admin (`php artisan db:seed --class=AdminSeeder`) | Wajib untuk Supabase / server publik |
| `EMAIL_DNS_CHECK` | Tolak email berdomain palsu saat daftar | Set `false` kalau sedang offline |

Gambar QRIS toko diunggah admin di **Admin → Tarif & QRIS** (cadangan: file `public/images/qris-toko.png`;
selama keduanya belum ada, checkout menampilkan QR contoh). Butuh `php artisan storage:link`.

Email status pesanan (diverifikasi / ditolak / siap diambil) dikirim lewat `MAIL_*` yang sama, dan bisa dimatikan
pelanggan di Pengaturan Akun.

> 🔒 `.env` berisi password database, Gmail, dan API key. **Jangan pernah di-commit atau dikirim ke grup.**
> Sebelum `git push`, cek `git status` — `.env` tidak boleh ada di daftar.

## 5. Halaman utama

| Pelanggan | Admin (`/admin`) |
|---|---|
| `/` Beranda · `/katalog` · `/katalog/{slug}` | `/admin/login` |
| `/layanan-cetak` · `/tanya-ai` (chatbot) | `/admin` Dashboard + Cek Order ID (pick-up) |
| `/keranjang` → `/checkout` → `/nota/{id}` | `/admin/pesanan` Verifikasi QRIS & terbitkan Order ID |
| `/register` · `/login` · `/lupa-password` | `/admin/pesanan-cetak` Antrian cetak (kanban) |
| | `/admin/rekap?bulan=2026-11` Unduh rekap bulanan Excel (tombol di Dashboard) |
| `/akun` Riwayat pesanan & pengaturan akun | `/admin/produk` Katalog produk · `/admin/tarif-cetak` |

**Alur pesanan:** keranjang → checkout (unggah bukti QRIS) → *Menunggu Verifikasi* → admin verifikasi →
Order ID `AM-YYMMDD-XXXX` terbit, stok berkurang → *Diproses* → *Siap Diambil* → pelanggan tunjukkan Order ID → *Selesai*.
Checkout mewajibkan email pelanggan sudah diverifikasi.

**Tips uji 2 akun sekaligus** tanpa login-logout: admin di `http://127.0.0.1:8000`, pelanggan di `http://localhost:8000`
(atau jendela Incognito / browser lain).

## 6. Testing

```bash
php artisan test
```

Test otomatis **selalu** memakai SQLite di memori (dikunci di `phpunit.xml` dan `tests/TestCase.php`),
jadi aman dijalankan kapan saja — tidak menyentuh Supabase. Jalankan sebelum setiap push; semua harus lulus.

## 7. Alur kerja Git tim

- `main` — versi stabil, hanya diubah lewat Pull Request.
- `be` — backend, `frontend` — frontend.
- Sebelum mulai kerja: `git pull`. Sebelum push: `php artisan test`, lalu `git status` (pastikan tidak ada `.env`).
- Setelah pull perubahan orang lain: `composer install`, `npm install`, `npm run build`, `php artisan migrate`.
- Mengubah halaman yang sudah disambungkan ke backend (file di `resources/views/pages/**`)? Kabari tim dulu supaya tidak bentrok.

## 8. Supabase: aktifkan RLS untuk tabel baru

Laravel memakai user pemilik tabel, jadi RLS tidak mengganggu aplikasi — RLS hanya menutup akses dari API publik Supabase.
Jalankan setelah `php artisan migrate` yang membuat tabel baru (Supabase → SQL Editor → Run):

```sql
do $$
declare t record;
begin
  for t in select tablename from pg_tables where schemaname = 'public' loop
    execute format('alter table public.%I enable row level security', t.tablename);
  end loop;
end $$;
```

## 9. Sebelum deploy / demo online

> Panduan lengkap untuk server Azure (Ubuntu + Nginx + HTTPS + cron) ada di **[DEPLOY-AZURE.md](DEPLOY-AZURE.md)**.
> Update berikutnya cukup `bash deploy/deploy.sh` di server.

- `.env` server: `APP_ENV=production`, `APP_DEBUG=false` (**wajib** — kalau `true`, halaman error membocorkan password).
- `APP_URL` = alamat website asli; isi `MAIL_*`, `LLM_API_KEY`, `ADMIN_*` di server.
- `composer install --no-dev --optimize-autoloader`, `npm run build`, `php artisan migrate --force`,
  `php artisan storage:link`, lalu `php artisan config:cache`, `route:cache`, `view:cache`.
- Jalankan scheduler (`php artisan schedule:run` tiap menit lewat cron) untuk menghapus log chat > 90 hari.
- Pilih hosting yang region-nya dekat dengan region Supabase supaya cepat.

## 10. Masalah umum

| Gejala | Penyebab & solusi |
|---|---|
| `could not find driver` | Ekstensi `pdo_pgsql` / `pdo_sqlite` belum aktif di `php.ini` |
| `tenant/user ... not found` | Project Supabase dijeda → Restore di dashboard Supabase |
| Tampilan berantakan / tanpa warna | `npm run build` belum dijalankan |
| Foto produk tidak tampil | `php artisan storage:link` belum dijalankan |
| `419 Page Expired` | Halaman form terlalu lama terbuka → muat ulang halaman lalu kirim lagi |
| Tidak bisa checkout | Email pelanggan belum diverifikasi (lihat kotak kuning di keranjang) |
| Email tidak sampai | `MAIL_MAILER=log` → cek `storage/logs/laravel.log`; kalau `smtp`, cek App Password & folder Spam |
| `The environment file is invalid` | Ada nilai berspasi di `.env` tanpa tanda kutip (mis. App Password) |
