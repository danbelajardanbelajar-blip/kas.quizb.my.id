# KasWarga

Pencatatan iuran dan kas RT/RW. PHP 8.1+ dan MySQL/MariaDB, tanpa Node.js, cocok untuk hosting cPanel.

## Mencoba di komputer sendiri

1. Jalankan `./jalankan-lokal.ps1`. Berkas `.env` dibuat otomatis dan data disimpan di `data/kaswarga.sqlite`.
2. Buka `http://localhost:8088/login.php?daftar=1` dan buat akun dengan username dan password.
3. Login Google boleh menyusul: isi `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` di `.env`, lalu di Google Cloud Console tambahkan redirect URI `http://localhost:8088/login.php`.

Server bawaan PHP hanya untuk mencoba. Server itu tidak membaca `.htaccess`, jadi jangan dibuka ke internet.

## Memasang di cPanel

1. Buat subdomain `kas.quizb.my.id`, database MySQL, dan pengguna databasenya.
2. Impor `database/schema.sql` lewat phpMyAdmin.
3. Unggah semua berkas termasuk `vendor`, kecuali `.env`, `data/*.sqlite`, dan `tests`.
4. Salin `.env.example` menjadi `.env` di server, lalu isi. `APP_URL=https://kas.quizb.my.id`, `DB_DRIVER=mysql`.
5. Bila memakai login Google, di Google Cloud Console tambahkan redirect URI `https://kas.quizb.my.id/login.php`.
6. Pastikan `https://kas.quizb.my.id/.env` dan `/database/schema.sql` menjawab 403.

Database yang dibuat sebelum ada login username: impor `database/migrasi-login-password.sql` sekali.

Menjadi admin: daftar dulu, isi `ADMIN_USERNAME` di `.env`, lalu keluar dan masuk lagi.

Akun demo: tombol "Coba akun demo" di halaman masuk membuat kas contoh terpisah untuk tiap pengunjung. Akun itu dihapus setelah 24 jam, saat ada pengunjung lain membuka demo. Langganan dan menambah pengurus dimatikan di sana.

Lupa password: admin menekan Reset di Panel admin, setelah memastikan peminta memang pemilik akun, lalu mengirim password sementaranya.

Ekstensi PHP: pdo_mysql, curl, mbstring, gd, zip, dom, xml, fileinfo.

## Server Nginx

Nginx tidak membaca `.htaccess`. Tambahkan ini di blok `server`, sebelum `location` untuk PHP, lalu muat ulang Nginx:

```nginx
location ~ ^/(includes|database|data|vendor|tests)(/|$) { return 403; }
location ~ /\.(?!well-known) { return 403; }
location ~ \.(sql|md|json|lock|log|ps1|sqlite)$ { return 403; }
```

## Midtrans

Isi `MIDTRANS_SERVER_KEY` dan `MIDTRANS_MODE`. Akun Midtrans yang sama dengan aplikasi lain bisa dipakai: setiap
transaksi mengirim header `X-Override-Notification`, sehingga notifikasinya masuk ke `webhook_midtrans.php` di sini
tanpa mengubah alamat notifikasi di dasbor. Halaman Langganan juga menanyakan status ke Midtrans sebagai cadangan.

Uang iuran warga tidak pernah lewat Midtrans atau aplikasi ini. Midtrans hanya untuk langganan Pro.

## Susunan

- `includes/app.php`: konfigurasi, database, sesi, hak akses, paket dan harga
- `includes/akun.php`: daftar dan masuk dengan username dan password
- `includes/demo.php`: akun demo dan data contohnya
- `includes/tagihan.php`: aturan iuran, tunggakan, pembayaran, saldo
- `includes/midtrans.php`, `includes/laporan.php`: langganan, serta laporan PDF dan Word
- `publik.php`, `saya.php`: link warga tanpa login

Uji perhitungan: `php tests/uji.php` (perlu ekstensi pdo_sqlite).
