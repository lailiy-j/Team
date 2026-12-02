# Deploy ke Azure (Ubuntu 24.04) — Teman Abadi Makmur

Panduan memasang website di VM Azure for Students. Ikuti berurutan; langkah 1–10 cukup **sekali**,
update berikutnya cukup langkah 12.

| Komponen | Nilai |
|---|---|
| Server | Azure VM `abadi-makmur-web` · Standard_B2ats_v2 (2 vCPU, 1 GB RAM) · **Japan West** |
| IP publik | `104.46.236.4` (static) |
| Alamat | `temanabadimakmur.japanwest.cloudapp.azure.com` (DNS name label — sesuaikan kalau beda) |
| Database | Supabase **project produksi** (terpisah dari project pengembangan tim) |
| Folder aplikasi | `/var/www/abadi-makmur` |
| Web server | Nginx + PHP 8.3-FPM (aplikasi butuh PHP ≥ 8.2) |

> ⚠️ Jangan pernah meng-commit `.env`, file `.pem`, atau password apa pun. `.env` hanya ada di server.

---

## 0. Persiapan (di laptop / browser)

1. **Kode sudah di GitHub.** Commit & push branch `be`. Yang di-deploy adalah branch `be` (berisi frontend + backend lengkap; `main` di repo ini masih riwayat lama yang terpisah).
2. **Project Supabase produksi.** Buat project baru di Supabase (region yang tersedia, mis. Tokyo).
   Ambil kredensial di **Connect → Session pooler** (host `aws-0-…pooler.supabase.com`, port `5432`,
   user `postgres.xxxx`). Simpan password-nya baik-baik.
3. **DNS name label** sudah diisi di Azure (Public IP → Configuration). Kalau belum, isi dulu — HTTPS butuh alamat ini.
4. Siapkan: App Password Gmail toko, API key Groq, email & password admin, alamat & jam toko.

## 1. Masuk ke server

Dari PowerShell di laptop:

```bash
ssh -i "$env:USERPROFILE\.ssh\abadi-makmur-web_key.pem" azureuser@104.46.236.4
```

Semua perintah di bawah dijalankan **di server** (prompt `azureuser@abadi-makmur-web:~$`).

## 2. Swap, update, zona waktu

RAM 1 GB terlalu kecil untuk `composer install` & `npm run build` → tambah swap 2 GB.

```bash
sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile && sudo mkswap /swapfile && sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
sudo apt update && sudo apt upgrade -y
sudo timedatectl set-timezone Asia/Jakarta
```

## 3. Pasang Nginx, PHP 8.3, Composer, Node 20, Certbot

```bash
sudo apt install -y nginx git unzip curl certbot python3-certbot-nginx \
  php8.3-fpm php8.3-cli php8.3-pgsql php8.3-sqlite3 php8.3-mbstring php8.3-xml \
  php8.3-zip php8.3-curl php8.3-bcmath php8.3-intl php8.3-gd composer
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
php -v && composer -V && node -v
```

Cek ekstensi wajib (`pdo_pgsql`, `zip`, `dom`, `mbstring`, `fileinfo`):

```bash
php -m | grep -E 'pdo_pgsql|zip|dom|mbstring|fileinfo'
```

## 4. Batas upload & memori PHP

File cetak bisa sampai 20 MB; membaca PDF butuh memori lebih.

```bash
sudo sed -i -e 's/^upload_max_filesize.*/upload_max_filesize = 25M/' \
  -e 's/^post_max_size.*/post_max_size = 26M/' \
  -e 's/^memory_limit.*/memory_limit = 256M/' \
  -e 's/^expose_php.*/expose_php = Off/' /etc/php/8.3/fpm/php.ini
sudo systemctl restart php8.3-fpm
```

## 5. Ambil kode dari GitHub

```bash
sudo usermod -aG www-data azureuser
sudo mkdir -p /var/www/abadi-makmur && sudo chown azureuser:www-data /var/www/abadi-makmur
```

Keluar (`exit`) lalu masuk SSH lagi supaya grup `www-data` aktif. Lalu:

**Kalau repo publik:**
```bash
git clone -b be https://github.com/lailiy-j/Team.git /var/www/abadi-makmur
```

**Kalau repo privat** — pakai *deploy key* (hanya bisa membaca repo ini):
```bash
ssh-keygen -t ed25519 -C "deploy abadi-makmur" -f ~/.ssh/github_deploy -N ""
cat ~/.ssh/github_deploy.pub
```
Salin isi yang tampil → GitHub repo → **Settings → Deploy keys → Add deploy key** (jangan centang *write access*).
Pemilik repo (`lailiy-j`) yang bisa menambahkannya. Lalu:
```bash
printf 'Host github.com\n  IdentityFile ~/.ssh/github_deploy\n' >> ~/.ssh/config
git clone -b be git@github.com:lailiy-j/Team.git /var/www/abadi-makmur
```

## 6. File `.env` produksi

```bash
cd /var/www/abadi-makmur
cp .env.example .env
nano .env
```

Ubah/isi baris berikut (simpan: `Ctrl+O`, Enter, keluar: `Ctrl+X`):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=http://temanabadimakmur.japanwest.cloudapp.azure.com
APP_TIMEZONE=Asia/Jakarta
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=aws-0-xxxx.pooler.supabase.com
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.xxxxxxxxxxxx
DB_PASSWORD=isi-password-supabase-produksi
DB_PERSISTENT=true

SESSION_DRIVER=file
QUEUE_CONNECTION=sync
CACHE_STORE=file

MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=emailtoko@gmail.com
MAIL_PASSWORD="app password gmail 16 huruf"
MAIL_FROM_ADDRESS=emailtoko@gmail.com

ADMIN_EMAIL=admin@emailtoko.com
ADMIN_PASSWORD="password-admin-yang-kuat"

ALAMAT_TOKO="Jl. ..., Tasikmalaya"
JAM_TOKO="Senin–Sabtu 08.00–20.00"

LLM_API_KEY=isi-key-groq
```

Hapus tanda `#` di depan baris `DB_*` kalau masih ada.

> Cara cepat: salin `.env` dari laptop (`scp -i <kunci.pem> .env azureuser@104.46.236.4:/var/www/abadi-makmur/.env`),
> lalu ubah baris `APP_ENV`, `APP_DEBUG`, `APP_URL`, `LOG_LEVEL`, `SESSION_DRIVER`, `QUEUE_CONNECTION`, `CACHE_STORE`,
> `DB_PERSISTENT` seperti di atas.

Pasang library PHP dulu (`artisan` butuh folder `vendor`), baru buat APP_KEY:

```bash
composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate --force
chmod 640 .env && sudo chown azureuser:www-data .env
```

## 7. Build pertama, migrasi, data awal

```bash
cd /var/www/abadi-makmur
php artisan storage:link
bash deploy/deploy.sh be
sudo -u www-data php artisan db:seed --class=CategorySeeder --force
sudo -u www-data php artisan db:seed --class=AdminSeeder --force
```

- `CategorySeeder` = 6 kategori + kata kunci chatbot. `AdminSeeder` = akun admin dari `ADMIN_EMAIL`/`ADMIN_PASSWORD`.
- Produk **asli** diinput lewat halaman admin. (Produk contoh: `db:seed --class=ProductSeeder --force` — opsional.)
- Setelah migrasi, aktifkan **RLS** di Supabase produksi (README bagian 8).

## 8. Nginx

```bash
sudo cp deploy/nginx-abadi-makmur.conf /etc/nginx/sites-available/abadi-makmur
sudo nano /etc/nginx/sites-available/abadi-makmur      # cek server_name = alamat DNS kamu
sudo ln -s /etc/nginx/sites-available/abadi-makmur /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

Buka `http://temanabadimakmur.japanwest.cloudapp.azure.com` di browser → beranda harus tampil.

## 9. HTTPS gratis (Let's Encrypt)

```bash
sudo certbot --nginx -d temanabadimakmur.japanwest.cloudapp.azure.com --redirect -m emailkamu@student.telkomuniversity.ac.id --agree-tos -n
```

Lalu ubah `.env` → `APP_URL=https://…` dan tambah `SESSION_SECURE_COOKIE=true`, kemudian:

```bash
sudo -u www-data php artisan config:cache
```

Sertifikat diperpanjang otomatis oleh certbot (cek: `sudo certbot renew --dry-run`).

## 10. Scheduler (cron)

Menghapus log chat > 90 hari, sekaligus membuat database dipakai tiap hari (Supabase gratis dijeda kalau 7 hari tidak dipakai).

```bash
echo '* * * * * cd /var/www/abadi-makmur && php artisan schedule:run >> /dev/null 2>&1' | sudo crontab -u www-data -
sudo crontab -u www-data -l
```

## 11. Setelah online — cek sebelum dipakai

- [ ] Login admin `https://…/admin/login`
- [ ] **Tarif & QRIS**: unggah gambar QRIS asli, cek tarif cetak
- [ ] **Kategori** & **Katalog Produk**: input produk asli + foto
- [ ] Daftar akun pelanggan baru → email verifikasi masuk (cek folder Spam)
- [ ] Satu pesanan lengkap: keranjang → checkout + bukti → admin verifikasi → email → nota PDF → siap diambil → selesai
- [ ] Layanan cetak (upload PDF), chatbot (tanya + lampiran 📎), rekap Excel bulan ini
- [ ] Buka di HP

## 12. Update berikutnya (setiap ada perubahan di `be`)

```bash
ssh -i "$env:USERPROFILE\.ssh\abadi-makmur-web_key.pem" azureuser@104.46.236.4
cd /var/www/abadi-makmur && bash deploy/deploy.sh
```

## 13. Backup file unggahan

Bukti bayar & file cetak ada di server (`storage/app`), **bukan** di Supabase. Unduh salinan berkala dari laptop:

```bash
ssh -i "$env:USERPROFILE\.ssh\abadi-makmur-web_key.pem" azureuser@104.46.236.4 "cd /var/www/abadi-makmur && tar czf ~/backup-storage.tgz storage/app"
scp -i "$env:USERPROFILE\.ssh\abadi-makmur-web_key.pem" azureuser@104.46.236.4:~/backup-storage.tgz .
```

## 14. Masalah umum

| Gejala | Cek / solusi |
|---|---|
| `500 Server Error` | `tail -50 /var/www/abadi-makmur/storage/logs/laravel.log` |
| `502 Bad Gateway` | `sudo systemctl status php8.3-fpm` → `sudo systemctl restart php8.3-fpm` |
| `413 Request Entity Too Large` saat upload | Langkah 4 (php.ini) & `client_max_body_size` di Nginx |
| `Permission denied` di storage | Jalankan ulang `bash deploy/deploy.sh` (memperbaiki hak akses) |
| `tenant/user ... not found` | Project Supabase dijeda → Restore di dashboard Supabase |
| Email tidak terkirim | Cek `MAIL_*`, App Password Gmail, folder Spam |
| Tampilan berantakan | `npm run build` gagal → lihat output `deploy.sh`, cek swap (`free -h`) |
| `npm run build` mati karena memori | Pastikan swap aktif (langkah 2) |
