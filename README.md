# LAPORAN KAS RT 01

Aplikasi pencatatan kas RT berbasis PHP dan MySQL. Halaman berbagi laporan (`laporan-bersama.php`) hanya menampilkan data; perubahan transaksi dilakukan melalui halaman admin.

## Menjalankan di XAMPP

1. Salin folder proyek ke `C:\xampp\htdocs`.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Impor `db.sql` melalui phpMyAdmin.
4. Salin `config.example.php` menjadi `config.local.php`, lalu ganti kata sandi admin.
5. Buka `http://localhost/Web%20laporan%20kas%20rt/laporan_kas_rt.html`.

Jangan unggah `config.local.php` ke GitHub. Untuk hosting, buat `config.local.php` di server dengan kata sandi admin dan kredensial database dari panel hosting. `api.php` dan `laporan-bersama.php` membaca pengaturan yang sama dari file itu. Alternatifnya, set environment variable `KAS_RT_ADMIN_PASSWORD`, `KAS_RT_DB_HOST`, `KAS_RT_DB_NAME`, `KAS_RT_DB_USER`, dan `KAS_RT_DB_PASS`.

GitHub menyimpan kode sumber; PHP dan MySQL harus dijalankan pada server yang mendukung keduanya agar aplikasi dan tautan laporan dapat digunakan.

## Deploy versi Vercel

Folder `vercel-app` berisi versi Node.js/Postgres untuk Vercel; jangan deploy folder root karena berkas PHP di root dipakai untuk XAMPP.

1. Buat project Postgres di Neon. Tabel transaksi dibuat otomatis saat API pertama kali dipakai; `vercel-app/schema.sql` tersedia jika ingin membuatnya manual.
2. Di Vercel, impor repo `rafifvaldis688-spec/Kas-RT01` dan pilih **Root Directory** `vercel-app`.
3. Tambahkan environment variables untuk Production dan Preview:
   - `DATABASE_URL`: connection string Neon (pilih pooled connection string).
   - `ADMIN_PASSWORD`: kata sandi admin yang Anda tentukan.
4. Deploy. Halaman utama membuka admin; tombol **Bagikan Laporan** menghasilkan tautan baca saja.

Simpan nilai environment tersebut hanya di pengaturan Vercel, jangan di GitHub. Vercel menjalankan API sebagai Node.js Functions, dan Neon menyediakan driver Postgres serverless yang digunakan proyek ini.

## Deploy ke hosting PHP/MySQL

1. Buat akun hosting gratis dan subdomain, lalu buat database MySQL dari panel hosting.
2. Upload isi folder proyek (termasuk `index.php` dan `logo-rt01.png`) ke folder web utama hosting.
3. Pilih database yang baru dibuat di phpMyAdmin hosting, lalu impor `db-hosting.sql`.
4. Salin `config.example.php` menjadi `config.local.php` di server. Isi `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, dan ubah `ADMIN_PASSWORD` sesuai nilai yang diberikan hosting.
5. Buka subdomain; `index.php` akan mengarahkan ke halaman admin. Tombol **Bagikan Laporan** menyalin tautan halaman warga yang hanya bisa dilihat.

Jangan unggah `config.local.php` ke repo atau membagikan kata sandi database/admin. Pada hosting gratis, layanan dan batas pemakaian dapat berubah mengikuti ketentuan penyedia.
