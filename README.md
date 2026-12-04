# LAPORAN KAS RT 01

Aplikasi pencatatan kas RT berbasis PHP dan MySQL. Halaman berbagi laporan (`laporan-bersama.php`) hanya menampilkan data; perubahan transaksi dilakukan melalui halaman admin.

## Menjalankan di XAMPP

1. Salin folder proyek ke `C:\xampp\htdocs`.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Impor `db.sql` melalui phpMyAdmin.
4. Salin `config.example.php` menjadi `config.local.php`, lalu ganti kata sandi admin.
5. Buka `http://localhost/Web%20laporan%20kas%20rt/laporan_kas_rt.html`.

Jangan unggah `config.local.php` ke GitHub. Untuk hosting, set environment variable `KAS_RT_ADMIN_PASSWORD` dan sesuaikan kredensial database di `api.php` serta `laporan-bersama.php`.

GitHub menyimpan kode sumber; PHP dan MySQL harus dijalankan pada server yang mendukung keduanya agar aplikasi dan tautan laporan dapat digunakan.
