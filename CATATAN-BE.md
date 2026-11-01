# Catatan untuk Tim Backend

Frontend sudah dibuat dengan Blade + data dummy. Data dummy ada di blok `@php` paling atas setiap halaman.
Tugas BE: ganti blok `@php` itu dengan data dari controller / database, nama field-nya dibuat sama supaya tampilan tidak perlu diubah.

---

## Halaman Katalog — `/katalog`
File: `resources/views/pages/user/katalog.blade.php`

### 1. Filter (form sidebar)
Form dikirim dengan **GET** ke `/katalog`. Parameter yang dikirim:

| Parameter | Isi | Contoh |
|---|---|---|
| `kategori[]` | nama kategori yang dicentang (bisa lebih dari satu) | `kategori[]=Alat Tulis&kategori[]=Buku & Kertas` |
| `harga_min` | angka, boleh kosong | `0` |
| `harga_max` | angka, boleh kosong | `100000` |
| `stok_tersedia` | `1` kalau dicentang | `1` |

Mohon setelah filter diterapkan, checkbox & input tetap terisi sesuai pilihan (`$k['cek']` = true untuk kategori yang dipilih).

### 2. Urutan (tombol Best Seller / Harga Termurah / Harga Termahal / Terbaru)
Saat ini hanya ganti tampilan tombol aktif (JavaScript). Usulan parameter: `?urut=best|termurah|termahal|terbaru`.

### 3. "Menampilkan X dari Y produk" + pagination
- X = jumlah produk di halaman ini, Y = total produk hasil filter.
- Pagination: 9–12 produk per halaman. Bisa pakai `->paginate(12)` lalu ganti `<nav>` pagination di FE dengan `{{ $produk->links() }}` (nanti FE bantu rapikan tampilannya).

### 4. Data produk yang dibutuhkan kartu
`nama`, `kategori`, `harga` (angka), `stok`, `terjual`, `best` (true/false), `gambar` (path foto, boleh null), `slug` (untuk link detail).

### 5. Daftar kategori di sidebar
`nama`, `jumlah` (jumlah produk per kategori).

---

## Halaman Detail Produk — `/katalog/{slug}`
File: `resources/views/pages/user/detail-produk.blade.php`
- Route sudah menerima `{slug}`, perlu controller untuk ambil produk berdasarkan slug.
- Field: `nama`, `kategori`, `harga`, `satuan`, `stok`, `terjual`, `best`, `deskripsi`, `foto` (array path, maks 4), `warna` (array nama + kode hex, boleh kosong), `spesifikasi` (pasangan label => nilai).
- "Sering dibeli bersama": 4 produk terkait (`nama`, `harga`, `gambar`).
- Tombol **+ Tambah ke Keranjang** & **Beli Sekarang** perlu dikirim ke BE beserta `jumlah` dan `warna` yang dipilih.

## Halaman Keranjang — `/keranjang`
File: `resources/views/pages/user/keranjang.blade.php`
- Data item: `nama`, `varian`, `harga`, `qty`, `gambar`. Item cetak: `file`, `detail`, `harga`.
- Tombol −/+ dan hapus saat ini hanya mengubah tampilan & total (JavaScript) → perlu disimpan ke BE (session/database).
- Total dihitung di FE untuk tampilan, tetapi **total final wajib dihitung ulang di BE**.

## Halaman Checkout & Pembayaran — `/checkout`
File: `resources/views/pages/user/pembayaran.blade.php`
- **Metode pembayaran hanya QRIS Toko + unggah bukti** (tidak pakai Midtrans).
- Form field: `nama`, `whatsapp`, `catatan`, `bukti` (file gambar, wajib, maks 5 MB).
- Form saat ini GET ke `/nota?menunggu=1` (demo) → ganti jadi **POST** ke route BE (tambahkan `@csrf`), simpan bukti ke storage, status pesanan = **Menunggu Verifikasi**.
- QR di halaman ini masih placeholder (`<x-qr />`) → ganti dengan **gambar QRIS statis toko** (`public/images/qris-toko.png`).

## Halaman Nota Digital — `/nota`
File: `resources/views/pages/user/nota.blade.php`
- Data: `order_id`, `waktu`, `nama`, `metode`, `ambil`, `status` (0 Menunggu Verifikasi, 1 Dibayar, 2 Diproses, 3 Siap Diambil, 4 Selesai), `items`.
- Halaman punya 2 tampilan: **menunggu verifikasi** (Order ID belum ada, tanpa QR & tombol unduh) dan **terverifikasi** (Order ID + QR + unduh nota). Demo: `/nota?menunggu=1`.
- **Order ID baru dibuat saat admin klik "Verifikasi & Terbitkan Order ID"** di halaman Admin Pesanan.
- QR nota masih placeholder → isi dengan QR berisi Order ID (dipakai admin untuk scan saat pick-up). Bisa pakai package `simplesoftwareio/simple-qrcode`.
- Tombol "Unduh Nota (PDF)" saat ini memakai print browser (Save as PDF). Kalau mau file PDF asli, bisa pakai `barryvdh/laravel-dompdf`.
- Route `/nota` perlu menerima Order ID, misalnya `/nota/{order_id}`, dan hanya bisa dibuka pemilik pesanan.

## Halaman Layanan Cetak — `/layanan-cetak`
File: `resources/views/pages/user/form-cetak.blade.php`
- Form field: `dokumen` (file PDF/DOCX/JPG/PNG, maks 20 MB, wajib), `jenis` (`bw` / `warna`), `ukuran` (A4, F4 / Folio, A3), `halaman` (teks, contoh `1-5, 8, 11-13`), `salinan` (angka), `catatan`.
- Tombol **Tambah ke Keranjang** & **Bayar Sekarang** → ganti jadi **POST** + `@csrf` ke route BE (simpan file ke storage, masukkan ke keranjang).
- Tarif per halaman masih dummy (Rp200 B/W, Rp1.000 warna) → ambil dari pengaturan toko / database.
- Estimasi dihitung di FE untuk tampilan → **harga final wajib dihitung ulang di BE**.
- Deteksi jumlah halaman PDF otomatis ("24 halaman terdeteksi") belum ada → bisa di BE (mis. package `smalot/pdfparser`) atau FE pakai pdf.js. Sementara user mengetik rentang halaman sendiri.

## Halaman Akun / Dashboard User — `/akun`
File: `resources/views/pages/user/dashboard.blade.php`
- Data user: `nama`, `inisial`, `email` (disamarkan), `hp`.
- Statistik: pesanan aktif, siap diambil, total pesanan.
- Pesanan terbaru: `order_id`, `status` (1–4), `pesan`.
- Riwayat: `id`, `tanggal`, `isi`, `total`, `status` (teks: Menunggu Verifikasi / Diproses / Siap Diambil / Selesai).
- Filter status saat ini JavaScript (tampilan). Kalau riwayat banyak, sebaiknya pakai query `?status=` + pagination di BE.
- Link **Detail** & **Lihat Nota** → `/nota/{order_id}`.
- **Pengaturan Akun** ada di halaman yang sama (`/akun#pengaturan`, dibuka dari menu atau tombol Edit Profil). Isinya 3 bagian, masing-masing perlu endpoint:
  - **Data profil**: `nama`, `email`, `whatsapp` → PUT, cek email unik.
  - **Ubah kata sandi**: `sandi_lama`, `sandi_baru` (min 8, huruf + angka), `sandi_konfirmasi` → cek sandi lama benar.
  - **Notifikasi**: `notif_wa` (true/false) → kirim WhatsApp saat status jadi Siap Diambil (opsional, kalau tim sempat).
- Admin **tidak** punya halaman Pengaturan Akun (sengaja dihapus dari desain).
- Halaman ini harus login (middleware `auth`). **Keluar** → POST ke route logout.

## Halaman Chatbot / Tanya AI — `/tanya-ai`
File: `resources/views/pages/user/chatbot.blade.php`
- Saat ini jawaban AI masih **dummy di JavaScript** (fungsi `jawabanDummy()`), berdasarkan kata kunci: murah / premium / best / cetak.
- Yang perlu BE:
  1. Endpoint, misalnya `POST /tanya-ai/kirim` → terima `{ pesan, chat_id }`, panggil AI (dengan data produk + stok dari database sebagai konteks), kembalikan JSON `{ teks, produk: [...] }`.
  2. FE nanti mengganti `jawabanDummy()` dengan `fetch()` ke endpoint tersebut (FE bantu sambungkan).
  3. Kartu rekomendasi produk butuh: `label` (Termurah / Best Seller / Murah), `nama`, `harga`, `gambar`, `id` produk.
  4. Tombol **+ Keranjang** & form cetak di chat → simpan ke keranjang yang sama dengan halaman Keranjang.
  5. Lampiran file (ikon 📎) → upload dokumen untuk dicetak.
  6. **Riwayat chat** di sidebar (judul tiap percakapan) + tombol **Chat Baru** → simpan percakapan per user.
- Angka "Keranjang (4)" di header masih statis → sama dengan badge keranjang navbar.
- Produk "Best Seller" yang ditandai admin (Admin Katalog Produk) dipakai sebagai acuan rekomendasi AI.

---

# ADMIN (`/admin/...`)
Semua halaman admin harus dilindungi login admin (middleware `auth` + cek role admin). Halaman **Admin Login** (`/admin/login`) form-nya masih GET ke dashboard → ganti POST + `@csrf`.

Status pesanan yang dipakai di seluruh aplikasi: **Menunggu Verifikasi → Diproses → Siap Diambil → Selesai**, plus **Ditolak** (kalau bukti pembayaran ditolak).

## Admin Dashboard — `/admin`
File: `resources/views/pages/admin/dashboard.blade.php`
- 4 statistik: pesanan hari ini (+ rincian web/chatbot), menunggu verifikasi, siap diambil, pendapatan hari ini (+ jumlah pesanan lunas).
- Grafik 7 hari: array `hari`, `web`, `chatbot` (dibuat dengan HTML/Tailwind, tidak perlu library).
- **Cek Order ID**: saat ini mencari di data dummy JS → butuh endpoint, misalnya `GET /admin/pesanan/cek/{order_id}` → `{ status, info }`; tombol **Tandai Selesai Diambil** → `PATCH` status ke Selesai.
- Tabel "Pesanan masuk • live": 5 pesanan terbaru. "Live" bisa pakai polling tiap 30 detik atau Laravel Reverb/Echo.
- Badge angka di sidebar (Pesanan 4, Pesanan Cetak 3) masih statis → `components/admin/sidebar.blade.php`.

## Admin Kelola Pesanan — `/admin/pesanan`
File: `resources/views/pages/admin/pesanan.blade.php`
- Data per pesanan: `id`, `nama`, `hp`, `sumber` (Web/Chatbot), `total`, `status`, `waktu`, `items` (nama + harga), `bukti` (URL gambar bukti QRIS).
- Tab status + pencarian Order ID/nama saat ini filter di JS. Kalau data banyak → query `?status=&cari=` + pagination.
- Gambar bukti saat ini kotak placeholder → ganti `<img src="URL bukti dari storage">`.
- Aksi yang perlu endpoint:
  - **Verifikasi & Terbitkan Order ID** → buat Order ID (format `AM-YYMMDD-XXXX`), status jadi **Diproses**.
  - **Tolak** → status **Ditolak** (sebaiknya ada alasan + notifikasi ke pelanggan).
  - **Ubah status** Diproses / Siap Diambil / Selesai (dikunci sampai pembayaran diverifikasi).
- Tidak ada Midtrans — verifikasi dilakukan manual oleh admin dengan mencocokkan nominal & waktu transfer.

## Admin Pesanan Cetak — `/admin/pesanan-cetak`
File: `resources/views/pages/admin/pesanan-cetak.blade.php`
- Hanya pesanan cetak yang **sudah diverifikasi** yang masuk antrian.
- Kolom kanban: `baru` → `dicetak` → `siap` → selesai (hilang dari papan).
- Data: `id`, `waktu`, `file`, `ukuran`, `halaman`, `salinan`, `jenis`, `catatan`, `nama`.
- Tombol unduh file → link download file dari storage.
- Tombol **Mulai Cetak / Tandai Siap Diambil / Cek Order ID & Selesai** → update status. "Tandai Siap Diambil" sebaiknya juga mengubah status pesanan utama jadi **Siap Diambil** (pelanggan dapat notifikasi).

## Admin Katalog Produk — `/admin/produk`
File: `resources/views/pages/admin/produk.blade.php`
- Data: `id`, `nama`, `sku`, `kategori`, `harga`, `stok`, `best`, `deskripsi`, `gambar`.
- Stok < 10 tampil "menipis", stok 0 tampil "Habis" (logika tampilan di FE).
- Filter cari / kategori / stok di JS → untuk 128 produk sebaiknya query di BE + pagination ("Halaman 1 dari 19" masih statis).
- Toggle **Best Seller** → `PATCH` field `best` (dipakai AI chatbot & halaman Beranda).
- Panel **Edit / Tambah Produk**: field `foto` (file), `nama`, `harga`, `stok`, `kategori`, `deskripsi`, `best` → POST (tambah) / PUT (edit) + `@csrf`. SKU dibuat otomatis oleh BE.
- Belum ada tombol hapus produk di desain.

---

## Lain-lain
- **Peta lokasi toko** di Beranda: cukup embed Google Maps di FE, tidak perlu BE.
- **Login Google / Apple / Facebook**: sudah dihapus dari desain, tidak perlu dibuat.
- Badge jumlah keranjang di navbar (angka merah) masih statis `3` → perlu data dari BE.

*(Semua 18 halaman FE sudah selesai. Kalau ada yang kurang jelas, tanya tim FE.)*
